<?php

namespace App\Jobs;

use App\Models\MesaParte;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Avisa al ciudadano que su trámite de Mesa de Partes cambió de estado,
 * con la respuesta del colegio (si la hay) y el enlace para consultarlo.
 */
class EnviarRespuestaMesaPartes implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $documentoId)
    {
    }

    public function handle(): void
    {
        $doc = MesaParte::find($this->documentoId);
        if (!$doc || blank($doc->correo)) {
            return;
        }

        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        $intro = match ($doc->estado) {
            'En revisión' => 'Su documento está siendo revisado por el personal de la institución.',
            'Observado'   => 'Su documento fue <b>observado</b>. Por favor revise el motivo y subsane lo indicado presentando un nuevo documento en Mesa de Partes.',
            'Aceptado'    => 'Su documento fue <b>aceptado</b>.',
            'Rechazado'   => 'Lamentamos informarle que su documento fue <b>rechazado</b>.',
            default       => 'El estado de su documento fue actualizado.',
        };

        $respuesta = filled($doc->respuesta)
            ? '<p><b>Respuesta de la institución:</b><br>' . nl2br($e($doc->respuesta)) . '</p>'
            : '';

        $urlConsulta = route('mesa.consulta');

        Mail::html("
            <p>Estimado/a <b>{$e($doc->remitente)}</b>,</p>
            <p>{$intro}</p>
            <p>
                <b>N.° de trámite:</b> {$e($doc->codigo)}<br>
                <b>Asunto:</b> {$e($doc->asunto)}<br>
                <b>Estado actual:</b> {$e($doc->estado)}
            </p>
            {$respuesta}
            <p>Puede consultar su trámite en cualquier momento en
               <a href=\"{$urlConsulta}\">{$urlConsulta}</a>
               con su número de trámite y su DNI.</p>
            <p>Atentamente,<br>Mesa de Partes — I.E. José Faustino Sánchez Carrión</p>
        ", function ($msg) use ($doc) {
            $msg->to($doc->correo)
                ->subject("Trámite {$doc->codigo}: {$doc->estado} - Mesa de Partes IE JFSC");
        });
    }
}
