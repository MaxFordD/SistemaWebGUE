<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AdminController extends Controller
{
    private const TZ = 'America/Lima';

    public function index(Request $request)
    {
        $usuario = $request->user();

        // Qué puede ver/hacer este usuario (el panel se arma según sus permisos,
        // así un Auxiliar no ve atajos que le darían 403).
        $esAdmin = $usuario->isSuperAdmin();
        $slugs   = $esAdmin ? collect() : $usuario->roles()
            ->with(['permisos' => fn($q) => $q->where('estado', 'A')])
            ->get()
            ->flatMap(fn($r) => $r->permisos->pluck('slug'))
            ->unique();
        $puede = fn(string $slug) => $esAdmin || $slugs->contains($slug);

        $can = [
            'sistema'     => $puede('usuarios.admin') || $puede('personas.admin') || $puede('roles.admin'),
            'noticias'    => $puede('noticias.admin'),
            'mesa'        => $puede('mesa.admin'),
            'alumnos'     => $puede('alumnos.admin'),
            'registrar'   => $puede('asistencia.registrar'),
            'reportes'    => $puede('asistencia.reportes'),
            'configurar'  => $puede('asistencia.configurar'),
            'bitacora'    => $puede('bitacora.ver') || $puede('bitacora.ver_mesa_partes'),
        ];
        $can['asistencia'] = $can['registrar'] || $can['reportes'] || $can['alumnos'];

        // Helper para recortar datetime2(7) a 6 decimales
        $fixDate = function ($fecha) {
            if (isset($fecha) && is_string($fecha)) {
                if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.(\d{7,})$/', $fecha)) {
                    return substr($fecha, 0, 26);
                }
            }
            return $fecha;
        };

        // 1) KPIs del sistema (solo para quien administra usuarios/contenidos)
        $stats = (object) [];
        if ($can['sistema'] || $can['noticias']) {
            $statsRow = DB::select('CALL sp_Sistema_ObtenerEstadisticas()');
            $stats = (object) ($statsRow[0] ?? []);
        }

        // 2) Últimas 5 noticias
        $ultimasNoticias = collect();
        if ($can['noticias']) {
            $ultimasNoticias = collect(DB::select('CALL sp_Noticia_Listar()'))
                ->map(function ($r) use ($fixDate) {
                    $r->fecha_publicacion = $fixDate($r->fecha_publicacion ?? null);
                    return $r;
                })
                ->take(5)
                ->values();
        }

        // 3) Mesa de partes pendientes
        $mpPendientes = collect();
        $mpTotalPendientes = 0;
        if ($can['mesa']) {
            $pend = collect(DB::select('CALL sp_MesaPartes_Listar()'))->where('estado', 'Pendiente');
            $mpTotalPendientes = $pend->count();
            $mpPendientes = $pend
                ->map(function ($r) use ($fixDate) {
                    $r->fecha_envio = $fixDate($r->fecha_envio ?? null);
                    return $r;
                })
                ->take(5)
                ->values();
        }

        // 4) Asistencia de hoy
        $asistencia = $can['asistencia'] ? $this->resumenAsistencia($can) : null;

        return view('admin.dashboard', compact(
            'stats',
            'ultimasNoticias',
            'mpPendientes',
            'mpTotalPendientes',
            'asistencia',
            'can'
        ));
    }

    /**
     * Resumen del día para el módulo de asistencia: alumnos activos, registros de hoy
     * por estado, secciones que aún no registran y alumnos que pasaron el umbral del mes.
     */
    private function resumenAsistencia(array $can): ?object
    {
        try {
            $ahora = now(self::TZ);
            $hoy   = $ahora->toDateString();
            $año   = (int) $ahora->format('Y');

            // ¿Hoy hay clases?
            $motivoNoHabil = null;
            if ($ahora->isWeekend()) {
                $motivoNoHabil = 'Fin de semana';
            } else {
                $motivoNoHabil = DB::table('DiaNoHabil')->where('fecha', $hoy)->value('motivo');
            }

            $alumnosActivos = DB::table('Alumno as a')
                ->join('Seccion as s', 's.seccion_id', '=', 'a.seccion_id')
                ->where('a.estado', 1)->where('s.estado', 1)->where('s.año_lectivo', $año)
                ->count();

            $porEstado = DB::table('Asistencia as asi')
                ->join('Alumno as a', 'a.alumno_id', '=', 'asi.alumno_id')
                ->where('asi.fecha', $hoy)->where('a.estado', 1)
                ->groupBy('asi.estado_asistencia')
                ->selectRaw('asi.estado_asistencia as estado, COUNT(*) as total')
                ->pluck('total', 'estado');

            $conteo = [
                'Asistio'     => (int) ($porEstado['Asistio'] ?? 0),
                'Tardanza'    => (int) ($porEstado['Tardanza'] ?? 0),
                'Falta'       => (int) ($porEstado['Falta'] ?? 0),
                'Justificada' => (int) ($porEstado['Justificada'] ?? 0),
            ];
            $registrados = array_sum($conteo);

            // Secciones con alumnos activos que todavía no tienen ningún registro hoy
            $seccionesPendientes = collect();
            if (!$motivoNoHabil) {
                $seccionesPendientes = DB::table('Seccion as s')
                    ->join('Grado as g', 'g.grado_id', '=', 's.grado_id')
                    ->where('s.estado', 1)->where('s.año_lectivo', $año)
                    ->whereExists(fn($q) => $q->from('Alumno as a')
                        ->whereColumn('a.seccion_id', 's.seccion_id')->where('a.estado', 1))
                    ->whereNotExists(fn($q) => $q->from('Asistencia as asi')
                        ->join('Alumno as a2', 'a2.alumno_id', '=', 'asi.alumno_id')
                        ->whereColumn('a2.seccion_id', 's.seccion_id')
                        ->where('asi.fecha', $hoy))
                    ->orderBy('g.nivel')->orderBy('g.grado_id')->orderBy('s.nombre')
                    ->get(['s.seccion_id', 's.nombre as seccion', 's.turno', 'g.nombre as grado', 'g.nivel']);
            }

            // Alumnos que alcanzaron el umbral de faltas + tardanzas en el mes (misma regla que el Historial)
            $alertas = collect();
            $umbral  = null;
            if ($can['reportes']) {
                $config = collect(DB::select('CALL sp_AsistenciaConfiguracion_Obtener()'))->first();
                $umbral = (int) ($config->umbral_alertas_mes ?? 3);

                $alertas = DB::table('Asistencia as asi')
                    ->join('Alumno as a', 'a.alumno_id', '=', 'asi.alumno_id')
                    ->join('Seccion as s', 's.seccion_id', '=', 'a.seccion_id')
                    ->join('Grado as g', 'g.grado_id', '=', 's.grado_id')
                    ->where('a.estado', 1)
                    ->whereYear('asi.fecha', $año)->whereMonth('asi.fecha', (int) $ahora->format('n'))
                    ->whereIn('asi.estado_asistencia', ['Falta', 'Tardanza'])
                    ->groupBy('a.alumno_id', 'a.nombres', 'a.apellidos', 'g.nombre', 's.nombre')
                    ->havingRaw('COUNT(*) >= ?', [$umbral])
                    ->orderByRaw('COUNT(*) DESC')
                    ->limit(8)
                    ->get([
                        'a.alumno_id', 'a.nombres', 'a.apellidos',
                        'g.nombre as grado', 's.nombre as seccion',
                        DB::raw("SUM(asi.estado_asistencia = 'Falta') as faltas"),
                        DB::raw("SUM(asi.estado_asistencia = 'Tardanza') as tardanzas"),
                    ]);
            }

            return (object) [
                'fecha'               => $ahora,
                'motivoNoHabil'       => $motivoNoHabil,
                'alumnosActivos'      => $alumnosActivos,
                'registrados'         => $registrados,
                'conteo'              => $conteo,
                'porcentaje'          => $alumnosActivos > 0 ? round($registrados * 100 / $alumnosActivos) : 0,
                'seccionesPendientes' => $seccionesPendientes,
                'alertas'             => $alertas,
                'umbral'              => $umbral,
            ];
        } catch (\Throwable $e) {
            Log::error('Dashboard - resumen de asistencia: ' . $e->getMessage());
            return null;
        }
    }
}
