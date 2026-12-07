<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MesaParte extends Model
{
    protected $table = 'Mesa_Partes';
    protected $primaryKey = 'documento_id';
    public $timestamps = false;

    /** Estados del trámite, en el orden en que normalmente avanza. */
    public const ESTADOS = ['Pendiente', 'En revisión', 'Observado', 'Aceptado', 'Rechazado'];

    /** Decisiones finales: solo Director/Administrador pueden cambiarlas después. */
    public const ESTADOS_FINALES = ['Aceptado', 'Rechazado'];

    /**
     * A qué estados puede pasar un trámite desde cada estado. Nunca se vuelve a
     * "Pendiente" y las decisiones finales no se cambian desde aquí (ver reabrir()).
     */
    public const TRANSICIONES = [
        'Pendiente'   => ['En revisión', 'Observado', 'Aceptado', 'Rechazado'],
        'En revisión' => ['Observado', 'Aceptado', 'Rechazado'],
        'Observado'   => ['En revisión', 'Aceptado', 'Rechazado'],
        'Aceptado'    => [],
        'Rechazado'   => [],
    ];

    /**
     * Estados que se pueden elegir en el formulario: el actual (para corregir solo la
     * respuesta) más los siguientes válidos. Vacío si ya es una decisión final.
     */
    public static function estadosPermitidos(?string $actual): array
    {
        if (in_array($actual, self::ESTADOS_FINALES, true)) {
            return [];
        }
        $siguientes = self::TRANSICIONES[$actual] ?? self::TRANSICIONES['Pendiente'];
        return array_values(array_unique(array_merge($actual ? [$actual] : [], $siguientes)));
    }

    /** Estados en los que el ciudadano necesita saber el porqué. */
    public const ESTADOS_CON_RESPUESTA = ['Observado', 'Rechazado'];

    public static function generarCodigo(int $documentoId, ?int $anio = null): string
    {
        return sprintf('MP-%d-%06d', $anio ?? (int) now('America/Lima')->format('Y'), $documentoId);
    }

    /** Clase de color Bootstrap para el badge de cada estado. */
    public static function colorEstado(?string $estado): string
    {
        return match ($estado) {
            'Pendiente'   => 'bg-warning text-dark',
            'En revisión' => 'bg-info text-dark',
            'Observado'   => 'bg-primary',
            'Aceptado'    => 'bg-success',
            'Rechazado'   => 'bg-danger',
            default       => 'bg-secondary',
        };
    }

    protected $fillable = [
        'codigo', 'remitente', 'dni', 'correo', 'asunto', 'detalle',
        'archivo', 'tipo_documento_id', 'fecha_envio', 'estado',
        'respuesta', 'fecha_respuesta', 'respondido_por',
        'notificacion_estado', 'notificacion_error',
    ];

    public function tipoDocumento()
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id', 'tipo_id');
    }
}
