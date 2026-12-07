@extends('layouts.app')

@section('title', 'Detalle Documento')

@section('content')
<div class="py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 fw-bold mb-0">
            <i class="bi bi-file-earmark-text me-2 text-primary"></i>Trámite
            <span class="font-monospace">{{ $doc->codigo ?? '#'.$doc->documento_id }}</span>
            <span class="badge fs-6 align-middle {{ \App\Models\MesaParte::colorEstado($doc->estado) }}">{{ $doc->estado }}</span>
        </h1>
        <a href="{{ route('admin.mesa.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-2"></i>Volver
        </a>
    </div>

    <div class="row g-4">
    <div class="col-12 col-lg-7">
    <div class="card shadow-sm h-100">
        <div class="card-header bg-white fw-bold"><i class="bi bi-person-lines-fill me-1"></i> Datos del documento</div>
        <div class="card-body">
            <p><strong>Remitente:</strong> {{ $doc->remitente }}</p>
            <p><strong>DNI:</strong> {{ $doc->dni ?? 'No especificado' }}</p>
            <p><strong>Correo:</strong> {{ $doc->correo ?? 'No proporcionado' }}</p>
            <p><strong>Asunto:</strong> {{ $doc->asunto }}</p>
            <p><strong>Detalle:</strong> {{ $doc->detalle ?? 'Sin detalle' }}</p>
            <p><strong>Tipo:</strong> {{ $doc->tipo_documento }}</p>
            <p><strong>Fecha de Envío:</strong> {{ \Carbon\Carbon::parse($doc->fecha_envio)->format('d/m/Y H:i') }}</p>
            <p>
                <strong>Notificación por correo:</strong>
                @php $notif = $doc->notificacion_estado ?? 'Pendiente'; @endphp
                @if($notif === 'Enviado')
                    <span class="badge bg-success">Enviado correctamente</span>
                @elseif($notif === 'Error')
                    <span class="badge bg-danger">Error al enviar</span>
                    @if($doc->notificacion_error)
                        <br><small class="text-muted">{{ $doc->notificacion_error }}</small>
                    @endif
                @else
                    <span class="badge bg-secondary">Pendiente</span>
                @endif
            </p>

            @if ($doc->archivo)
                <p><strong>Archivos adjuntos:</strong></p>
                @php
                    $archivos = array_filter(array_map('trim', explode(';', $doc->archivo)));
                @endphp
                <div class="d-flex flex-wrap gap-2">
                    @foreach($archivos as $archivo)
                        @php
                            $nombreArchivo = basename(str_replace('/storage/', '', $archivo));
                            $extension = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
                            $esImagen = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                        @endphp
                        <a href="{{ asset($archivo) }}" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
                            @if($esImagen)
                                <i class="bi bi-image me-2"></i>
                            @elseif($extension === 'pdf')
                                <i class="bi bi-file-pdf me-2"></i>
                            @elseif(in_array($extension, ['doc', 'docx']))
                                <i class="bi bi-file-word me-2"></i>
                            @else
                                <i class="bi bi-paperclip me-2"></i>
                            @endif
                            {{ $nombreArchivo }}
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-muted"><i class="bi bi-info-circle me-2"></i>No se adjuntó archivo.</p>
            @endif
        </div>
    </div>
    </div>

    {{-- === Estado y respuesta al ciudadano === --}}
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-bold"><i class="bi bi-reply-fill me-1"></i> Estado y respuesta</div>
            <div class="card-body">
                @if ($doc->fecha_respuesta)
                    <div class="small text-muted mb-3">
                        Última actualización: {{ \Carbon\Carbon::parse($doc->fecha_respuesta)->format('d/m/Y H:i') }}
                        @if ($doc->respondido_por_usuario) por <strong>{{ $doc->respondido_por_usuario }}</strong> @endif
                    </div>
                @endif

                @if ($esFinal)
                    <div class="alert alert-secondary small">
                        <i class="bi bi-lock-fill me-1"></i>
                        Este trámite ya tiene una <strong>decisión final</strong> y no se puede cambiar.
                    </div>
                    @if (filled($doc->respuesta))
                        <div class="fw-semibold small mb-1">Respuesta enviada</div>
                        <div class="border rounded p-2 small mb-3" style="white-space: pre-line;">{{ $doc->respuesta }}</div>
                    @endif

                    @if ($puedeReabrir)
                        <details class="border rounded p-2" @if($errors->has('motivo')) open @endif>
                            <summary class="small fw-semibold text-danger">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reabrir trámite (solo si hubo un error)
                            </summary>
                            <form action="{{ route('admin.mesa.reabrir', $doc->documento_id) }}" method="POST" class="mt-2 js-confirmable"
                                  data-confirm="¿Reabrir el trámite {{ $doc->codigo }}? Volverá a &quot;En revisión&quot; y quedará registrado en la bitácora.">
                                @csrf
                                <p class="small text-muted mb-2">
                                    El trámite volverá a <strong>En revisión</strong>. El motivo queda en la bitácora
                                    y el ciudadano lo verá al consultar su trámite.
                                </p>
                                <textarea name="motivo" rows="3" maxlength="1000" class="form-control form-control-sm mb-2" required minlength="10"
                                          placeholder="Ej.: Se rechazó por error, el DNI sí estaba adjunto.">{{ old('motivo') }}</textarea>
                                @if (filled($doc->correo))
                                    <div class="form-check mb-2">
                                        <input type="hidden" name="notificar" value="0">
                                        <input class="form-check-input" type="checkbox" name="notificar" value="1" id="notificarReabrir" checked>
                                        <label class="form-check-label small" for="notificarReabrir">Avisar por correo al ciudadano</label>
                                    </div>
                                @endif
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reabrir trámite
                                </button>
                            </form>
                        </details>
                    @else
                        <div class="small text-muted">Si fue un error, pide al Director o Administrador que lo reabra.</div>
                    @endif
                @else
                    <form action="{{ route('admin.mesa.estado', $doc->documento_id) }}" method="POST" id="formEstadoMesa">
                        @csrf
                        <div class="mb-3">
                            <label for="estado" class="form-label fw-semibold">Estado</label>
                            <select name="estado" id="estado" class="form-select">
                                @foreach ($estados as $e)
                                    <option value="{{ $e }}" @selected(old('estado', $doc->estado) === $e)>{{ $e }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">
                                <strong>Observado:</strong> falta algo y el ciudadano debe subsanarlo.
                                <strong>Aceptado/Rechazado:</strong> decisión final, ya no se podrá cambiar.
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="respuesta" class="form-label fw-semibold">
                                Respuesta al ciudadano
                                <span class="text-danger d-none" id="respuestaObligatoria">*</span>
                            </label>
                            <textarea name="respuesta" id="respuesta" rows="5" maxlength="2000" class="form-control"
                                      placeholder="Ej.: Falta adjuntar copia del DNI del apoderado.">{{ old('respuesta', $doc->respuesta) }}</textarea>
                            <div class="form-text">El ciudadano verá este texto al consultar su trámite. Obligatorio si es Observado o Rechazado.</div>
                        </div>
                        @if (filled($doc->correo))
                            <div class="form-check mb-3">
                                <input type="hidden" name="notificar" value="0">
                                <input class="form-check-input" type="checkbox" name="notificar" value="1" id="notificar" @checked(old('notificar', '1') === '1')>
                                <label class="form-check-label" for="notificar">
                                    Avisar por correo a <strong>{{ $doc->correo }}</strong>
                                </label>
                            </div>
                        @else
                            <div class="small text-muted mb-3">
                                <i class="bi bi-envelope-slash me-1"></i>
                                El ciudadano no dejó correo: solo podrá ver la respuesta consultando su trámite.
                            </div>
                        @endif
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i>Guardar
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    </div>
</div>
@endsection

@push('scripts')
<script defer src="{{ asset('js/admin-mesa.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var estado = document.getElementById('estado');
    var marca  = document.getElementById('respuestaObligatoria');
    var resp   = document.getElementById('respuesta');
    if (!estado) return;
    var conRespuesta = @json(\App\Models\MesaParte::ESTADOS_CON_RESPUESTA);
    function actualizar() {
        var req = conRespuesta.indexOf(estado.value) !== -1;
        marca.classList.toggle('d-none', !req);
        resp.required = req;
    }
    estado.addEventListener('change', actualizar);
    actualizar();

    var finales = @json(\App\Models\MesaParte::ESTADOS_FINALES);
    document.getElementById('formEstadoMesa').addEventListener('submit', function (e) {
        if (finales.indexOf(estado.value) !== -1 &&
            !window.confirm('"' + estado.value + '" es una decisión final: después ya no se podrá cambiar. ¿Continuar?')) {
            e.preventDefault();
        }
    });
});
</script>
@endpush
