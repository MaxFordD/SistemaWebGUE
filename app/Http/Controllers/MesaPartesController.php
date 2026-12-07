<?php

namespace App\Http\Controllers;

use App\Models\MesaParte;
use App\Services\ArchivoService;
use App\Jobs\EnviarNotificacionMesaPartes;
use App\Jobs\EnviarRespuestaMesaPartes;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MesaPartesController extends Controller
{

    protected $archivoService;

    public function __construct(ArchivoService $archivoService)
    {
        $this->archivoService = $archivoService;
    }
    /**
     * Mostrar el formulario de registro de documentos
     */
    public function create()
    {
        $tipos = DB::table('Tipos_Documento')->orderBy('nombre')->get();
        return view('mesa.create', compact('tipos'));
    }

    /**
     * Guardar un nuevo registro en Mesa de Partes
     */
    public function store(Request $request)
    {
        // Honeypot anti-bots: campo invisible para personas; si viene relleno, es un bot.
        // Se responde como si todo hubiera salido bien para no delatar el filtro.
        if (filled($request->input('sitio_web'))) {
            return redirect()->route('mesa.create')->with('success', 'Documento enviado correctamente.');
        }

        $request->validate([
            'remitente' => ['required', 'max:150', 'regex:/^[\p{L}\s\.\'\-]+$/u'],
            'dni' => ['required', 'string', 'size:8', 'regex:/^[0-9]+$/'],
            'asunto' => 'required|max:200',
            'detalle' => 'nullable|string|max:2000',
            'tipo_documento_id' => 'required|exists:Tipos_Documento,tipo_id',
            'archivos' => 'nullable|array|max:5',
            'archivos.*' => 'file|mimes:pdf,docx,jpg,png|max:5120',
            'correo' => 'nullable|email'
        ], [
            'remitente.regex' => 'El remitente solo debe contener letras.',
            'dni.required'    => 'El DNI es obligatorio.',
            'dni.size'        => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.regex'       => 'El DNI solo debe contener números.',
            'archivos.max'    => 'Puedes adjuntar como máximo 5 archivos.',
            'archivos.*.max'  => 'Cada archivo puede pesar como máximo 5 MB.',
            'archivos.*.mimes'=> 'Solo se permiten archivos PDF, DOCX, JPG o PNG.',
        ]);

        // Usar servicio para guardar archivos
        $storedPaths = [];
        $originalNames = [];

        if ($request->hasFile('archivos')) {
            [$storedPaths, $originalNames] = $this->archivoService->guardarMultiples(
                $request->file('archivos'),
                'mesa_partes'
            );
        }

        // Guardar en la base de datos
        $mesa = MesaParte::create([
            'remitente' => $request->remitente,
            'dni' => $request->dni,
            'correo' => $request->correo,
            'asunto' => $request->asunto,
            'detalle' => $request->detalle,
            'archivo' => $this->archivoService->concatenarRutas($storedPaths),
            'tipo_documento_id' => $request->tipo_documento_id,
            'estado' => 'Pendiente',
        ]);

        // Número de expediente que se entrega al ciudadano para consultar su trámite
        $mesa->codigo = MesaParte::generarCodigo($mesa->documento_id);
        $mesa->save();

        // Obtener nombre del tipo de documento
        $tipoDocumento = DB::table('Tipos_Documento')
            ->where('tipo_id', $request->tipo_documento_id)
            ->value('nombre');

        // Enviar correos. Con QUEUE_CONNECTION=sync corre en el momento: si el servidor de
        // correo falla, el documento YA está guardado, así que el ciudadano igual debe recibir
        // su número de trámite. El job deja el error registrado (notificacion_estado = Error)
        // y el admin lo ve en la lista de Mesa de Partes.
        $correoEnviado = true;
        try {
            EnviarNotificacionMesaPartes::dispatch(
                $mesa,
                $storedPaths,
                $originalNames,
                $request->correo,
                $tipoDocumento
            );
        } catch (\Throwable $e) {
            $correoEnviado = false;
            Log::error("Mesa de Partes {$mesa->codigo}: documento guardado, pero falló el envío de correos: " . $e->getMessage());
        }

        return redirect()->route('mesa.create')
            ->with('success', 'Documento enviado correctamente.')
            ->with('mesa_codigo', $mesa->codigo)
            ->with('mesa_con_correo', filled($request->correo) && $correoEnviado);
    }

    /**
     * Formulario público "Consulta tu trámite"
     */
    public function consulta()
    {
        return view('mesa.consulta', ['resultado' => null]);
    }

    /**
     * Resultado de la consulta pública: exige código + DNI, así nadie puede
     * ver trámites ajenos solo adivinando números de expediente.
     */
    public function consultar(Request $request)
    {
        $request->merge(['codigo' => strtoupper(trim((string) $request->codigo))]);

        $request->validate([
            'codigo' => ['required', 'regex:/^MP-\d{4}-\d{6}$/'],
            'dni'    => ['required', 'string', 'size:8', 'regex:/^[0-9]+$/'],
        ], [
            'codigo.required' => 'Ingresa el código de tu trámite.',
            'codigo.regex'    => 'El código debe tener el formato MP-2026-000123.',
            'dni.required'    => 'Ingresa el DNI con el que enviaste el documento.',
            'dni.size'        => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.regex'       => 'El DNI solo debe contener números.',
        ]);

        $resultado = collect(DB::select('CALL sp_MesaPartes_ConsultarPublico(?, ?)', [
            $request->codigo, $request->dni,
        ]))->first();

        if (!$resultado) {
            return back()->withInput()
                ->with('error', 'No encontramos un trámite con ese código y DNI. Revisa que estén bien escritos.');
        }

        return view('mesa.consulta', compact('resultado'));
    }

    // Mostrar lista de documentos (para el administrador)
    public function index(Request $request)
    {
        $estado  = $request->get('estado', '');
        $buscar  = trim((string) $request->get('q', ''));
        $perPage = 15;
        $page    = max(1, (int) $request->get('page', 1));

        $todos = collect(DB::select('CALL sp_MesaPartes_Listar()'));

        if ($estado !== '') {
            $todos = $todos->filter(fn($d) => $d->estado === $estado)->values();
        }

        if ($buscar !== '') {
            $needle = mb_strtolower($buscar);
            $todos = $todos->filter(fn($d) =>
                str_contains(mb_strtolower((string) $d->codigo), $needle) ||
                str_contains((string) $d->dni, $needle) ||
                str_contains(mb_strtolower((string) $d->remitente), $needle) ||
                str_contains(mb_strtolower((string) $d->asunto), $needle)
            )->values();
        }

        $documentos = new LengthAwarePaginator(
            $todos->forPage($page, $perPage)->values(),
            $todos->count(),
            $perPage,
            $page,
            ['path' => url()->current(), 'query' => $request->query()]
        );

        $estados = MesaParte::ESTADOS;

        return view('admin.mesa.index', compact('documentos', 'estado', 'estados', 'buscar'));
    }

    // Mostrar detalle de un documento
    public function show($id)
    {
        $documento = DB::select('CALL sp_MesaPartes_ObtenerPorId(?)', [$id]);
        if (empty($documento)) {
            abort(404);
        }
        $doc = $documento[0];

        // Obtener nombre del tipo de documento si el SP no lo devuelve
        if (!isset($doc->tipo_documento) && isset($doc->tipo_documento_id)) {
            $tipo = DB::table('Tipos_Documento')
                ->where('tipo_id', $doc->tipo_documento_id)
                ->value('nombre');
            $doc->tipo_documento = $tipo ?? 'Sin tipo';
        }

        // Solo se ofrecen los estados a los que el trámite puede pasar desde el actual
        $estados       = MesaParte::estadosPermitidos($doc->estado);
        $esFinal       = in_array($doc->estado, MesaParte::ESTADOS_FINALES, true);
        $puedeReabrir  = $esFinal && auth()->user()->isSuperAdmin();

        return view('admin.mesa.show', compact('doc', 'estados', 'esFinal', 'puedeReabrir'));
    }

    // Actualizar estado y respuesta al ciudadano (opcionalmente le avisa por correo)
    public function updateEstado(Request $request, $id)
    {
        $actual = collect(DB::select('CALL sp_MesaPartes_ObtenerPorId(?)', [$id]))->first();
        if (!$actual) {
            abort(404);
        }

        // Las decisiones finales no se cambian desde aquí, ni siquiera el admin:
        // el ciudadano ya fue notificado. Para corregir un error está "Reabrir trámite".
        if (in_array($actual->estado, MesaParte::ESTADOS_FINALES, true)) {
            return redirect()->route('admin.mesa.show', $id)
                ->with('error', "Este trámite ya tiene una decisión final (\"{$actual->estado}\") y no se puede cambiar. "
                    . 'Si fue un error, el Director o Administrador puede usar "Reabrir trámite".');
        }

        $permitidos = MesaParte::estadosPermitidos($actual->estado);

        $request->validate([
            'estado'    => ['required', 'string', \Illuminate\Validation\Rule::in($permitidos)],
            'respuesta' => ['nullable', 'string', 'max:2000',
                            'required_if:estado,' . implode(',', MesaParte::ESTADOS_CON_RESPUESTA)],
            'notificar' => ['nullable', 'boolean'],
        ], [
            'estado.in'             => "Desde \"{$actual->estado}\" solo se puede pasar a: " . implode(', ', $permitidos) . '.',
            'respuesta.required_if' => 'Escribe el motivo: el ciudadano necesita saber por qué su documento quedó ":value".',
            'respuesta.max'         => 'La respuesta no puede superar los 2000 caracteres.',
        ]);

        return $this->aplicarEstado(
            $actual, $request->estado, $request->respuesta, $request->boolean('notificar'),
            "Cambió el estado de {$actual->codigo} \"{$actual->asunto}\" de {$actual->estado} a {$request->estado} en Mesa de Partes"
        );
    }

    /**
     * Reabrir un trámite con decisión final (Aceptado/Rechazado) por un error.
     * Solo Director/Administrador, con motivo obligatorio que queda en la bitácora
     * y que se le muestra al ciudadano. El trámite vuelve a "En revisión".
     */
    public function reabrir(Request $request, $id)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Solo Director o Administrador pueden reabrir un trámite.');
        }

        $actual = collect(DB::select('CALL sp_MesaPartes_ObtenerPorId(?)', [$id]))->first();
        if (!$actual) {
            abort(404);
        }
        if (!in_array($actual->estado, MesaParte::ESTADOS_FINALES, true)) {
            return redirect()->route('admin.mesa.show', $id)
                ->with('error', 'Solo se pueden reabrir trámites Aceptados o Rechazados.');
        }

        $request->validate([
            'motivo'    => ['required', 'string', 'min:10', 'max:1000'],
            'notificar' => ['nullable', 'boolean'],
        ], [
            'motivo.required' => 'Escribe el motivo por el que se reabre el trámite.',
            'motivo.min'      => 'Explica el motivo con un poco más de detalle (mínimo 10 caracteres).',
        ]);

        $respuesta = "Su trámite fue reabierto para una nueva revisión (antes: {$actual->estado}). Motivo: " . trim($request->motivo);

        return $this->aplicarEstado(
            $actual, 'En revisión', $respuesta, $request->boolean('notificar'),
            "REABRIÓ el trámite {$actual->codigo} \"{$actual->asunto}\" (estaba {$actual->estado}). Motivo: " . trim($request->motivo)
        );
    }

    /**
     * Guarda el nuevo estado + respuesta, lo registra en la bitácora y, si se pidió,
     * avisa al ciudadano por correo.
     */
    private function aplicarEstado(object $actual, string $estado, ?string $respuesta, bool $notificar, string $accionBitacora)
    {
        $id = (int) $actual->documento_id;

        DB::statement('SET @resultado = 0, @mensaje = ""');
        DB::statement('CALL sp_MesaPartes_CambiarEstado(?, ?, ?, ?, @resultado, @mensaje)', [
            $id, $estado, $respuesta, auth()->user()->usuario_id,
        ]);
        $out = DB::selectOne('SELECT @resultado as resultado, @mensaje as mensaje');

        if ((int) ($out->resultado ?? 0) !== 1) {
            return redirect()->route('admin.mesa.show', $id)
                ->with('error', $out->mensaje ?? 'No se pudo actualizar el documento.');
        }

        $this->registrarBitacora('mesa_partes', $accionBitacora);

        $mensaje = 'Estado actualizado a "' . $estado . '".';

        if ($notificar && filled($actual->correo)) {
            try {
                EnviarRespuestaMesaPartes::dispatch($id);
                $mensaje .= ' Se notificó al ciudadano por correo.';
            } catch (\Throwable $e) {
                Log::error('Mesa de Partes - no se pudo notificar el cambio de estado: ' . $e->getMessage());
                return redirect()->route('admin.mesa.show', $id)
                    ->with('warning', $mensaje . ' Pero NO se pudo enviar el correo al ciudadano: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.mesa.show', $id)->with('success', $mensaje);
    }

    /**
     * Eliminar un documento de Mesa de Partes
     */
    public function destroy($id)
    {
        try {
            // Intentar obtener el documento para eliminar archivos físicos
            $documento = DB::select('CALL sp_MesaPartes_ObtenerPorId(?)', [$id]);
            $asunto    = $documento[0]->asunto ?? "documento #{$id}";

            if (!empty($documento) && !empty($documento[0]->archivo)) {
                // Usar servicio para eliminar archivos físicos
                $this->archivoService->eliminarArchivos($documento[0]->archivo);
            }

            // Intentar usar stored procedure si existe, sino usar Eloquent
            try {
                // Inicializar variables de salida
                DB::statement('SET @resultado = 0, @mensaje = ""');

                // Llamar al procedimiento
                DB::statement('CALL sp_MesaPartes_Eliminar(?, @resultado, @mensaje)', [$id]);

                // Obtener resultados
                $out = DB::select('SELECT @resultado as resultado, @mensaje as mensaje');
                $resultado = (int)($out[0]->resultado ?? 0);
                $mensaje = $out[0]->mensaje ?? 'Documento eliminado correctamente';

                if ($resultado === 1) {
                    $this->registrarBitacora('mesa_partes', "Eliminó el documento \"{$asunto}\" de Mesa de Partes");
                    return redirect()->route('admin.mesa.index')->with('success', $mensaje);
                } else {
                    return redirect()->route('admin.mesa.index')->with('error', $mensaje);
                }
            } catch (\Exception $e) {
                // Si no existe el SP, usar Eloquent
                $mesaParte = MesaParte::find($id);
                if ($mesaParte) {
                    $mesaParte->delete();
                    $this->registrarBitacora('mesa_partes', "Eliminó el documento \"{$asunto}\" de Mesa de Partes");
                    return redirect()->route('admin.mesa.index')->with('success', 'Documento eliminado correctamente');
                } else {
                    return redirect()->route('admin.mesa.index')->with('error', 'Documento no encontrado');
                }
            }
        } catch (\Exception $e) {
            Log::error('Error al eliminar documento de Mesa de Partes: ' . $e->getMessage());
            return redirect()->route('admin.mesa.index')->with('error', 'Error al eliminar el documento');
        }
    }
}

