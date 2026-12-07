@extends('layouts.app')

@section('title', 'Consulta tu trámite - Mesa de Partes')
@section('body_class', 'waves-compact')

@push('styles')
<style>
    .tramite-pasos { display: flex; justify-content: space-between; position: relative; margin: 1.5rem 0 .5rem; }
    .tramite-pasos::before {
        content: ""; position: absolute; top: 18px; left: 10%; right: 10%;
        height: 3px; background: #dee2e6; z-index: 0;
    }
    .tramite-paso { flex: 1; text-align: center; position: relative; z-index: 1; font-size: .8rem; color: #6c757d; }
    .tramite-paso .circulo {
        width: 38px; height: 38px; border-radius: 50%; margin: 0 auto .35rem;
        display: flex; align-items: center; justify-content: center;
        background: #fff; border: 3px solid #dee2e6; color: #adb5bd; font-size: 1.05rem;
    }
    .tramite-paso.hecho .circulo  { border-color: #198754; background: #198754; color: #fff; }
    .tramite-paso.actual .circulo { border-color: #7a1a0c; background: #7a1a0c; color: #fff; }
    .tramite-paso.actual.rechazo .circulo { border-color: #dc3545; background: #dc3545; }
    .tramite-paso.actual, .tramite-paso.hecho { color: #212529; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="container py-4" style="max-width: 760px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-search me-2"></i>Consulta tu trámite</h1>
        <a href="{{ route('mesa.create') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Volver a Mesa de Partes
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <p class="text-muted">
                Ingresa el <strong>número de trámite</strong> que recibiste al enviar tu documento
                y el <strong>DNI</strong> con el que lo enviaste.
            </p>
            <form action="{{ route('mesa.consultar') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-12 col-md-5">
                    <label for="codigo" class="form-label">N.° de trámite</label>
                    <input type="text" id="codigo" name="codigo" class="form-control text-uppercase font-monospace"
                           value="{{ old('codigo', $resultado->codigo ?? '') }}" placeholder="MP-2026-000123"
                           maxlength="20" required autocomplete="off">
                </div>
                <div class="col-12 col-md-4">
                    <label for="dni" class="form-label">DNI</label>
                    <input type="text" id="dni" name="dni" class="form-control" value="{{ old('dni') }}"
                           inputmode="numeric" pattern="[0-9]{8}" maxlength="8" placeholder="12345678" required autocomplete="off">
                </div>
                <div class="col-12 col-md-3 d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>Consultar
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($resultado)
        @php
            $estado    = $resultado->estado;
            $rechazado = $estado === 'Rechazado';
            // Pasos visibles del trámite; "Observado" se muestra en el paso de revisión.
            $nivel = match ($estado) {
                'Pendiente'              => 0,
                'En revisión', 'Observado' => 1,
                'Aceptado', 'Rechazado'  => 2,
                default                  => 0,
            };
            $pasos = [
                ['icon' => 'bi-inbox-fill',    'label' => 'Recibido'],
                ['icon' => $estado === 'Observado' ? 'bi-exclamation-lg' : 'bi-eye-fill', 'label' => $estado === 'Observado' ? 'Observado' : 'En revisión'],
                ['icon' => $rechazado ? 'bi-x-lg' : 'bi-check-lg', 'label' => $rechazado ? 'Rechazado' : 'Atendido'],
            ];
            $fmt = function ($f) {
                try { return $f ? \Carbon\Carbon::parse($f)->format('d/m/Y H:i') : null; } catch (\Throwable $e) { return null; }
            };
        @endphp

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small">Trámite</div>
                        <div class="fs-4 fw-bold font-monospace">{{ $resultado->codigo }}</div>
                    </div>
                    <span class="badge fs-6 {{ \App\Models\MesaParte::colorEstado($estado) }}">{{ $estado }}</span>
                </div>

                <div class="tramite-pasos" aria-label="Avance del trámite">
                    @foreach ($pasos as $i => $p)
                        <div class="tramite-paso {{ $i < $nivel ? 'hecho' : '' }} {{ $i === $nivel ? 'actual' : '' }} {{ $i === $nivel && ($rechazado || $estado === 'Observado') ? 'rechazo' : '' }}">
                            <div class="circulo"><i class="bi {{ $p['icon'] }}"></i></div>
                            {{ $p['label'] }}
                        </div>
                    @endforeach
                </div>

                <dl class="row small mt-4 mb-0">
                    <dt class="col-sm-4">Remitente</dt>
                    <dd class="col-sm-8">{{ $resultado->remitente }}</dd>
                    <dt class="col-sm-4">Asunto</dt>
                    <dd class="col-sm-8">{{ $resultado->asunto }}</dd>
                    <dt class="col-sm-4">Tipo de documento</dt>
                    <dd class="col-sm-8">{{ $resultado->tipo_documento ?? '—' }}</dd>
                    <dt class="col-sm-4">Fecha de envío</dt>
                    <dd class="col-sm-8">{{ $fmt($resultado->fecha_envio) ?? '—' }}</dd>
                    @if ($resultado->fecha_respuesta)
                        <dt class="col-sm-4">Última actualización</dt>
                        <dd class="col-sm-8">{{ $fmt($resultado->fecha_respuesta) }}</dd>
                    @endif
                </dl>

                @if (filled($resultado->respuesta))
                    <div class="alert {{ $rechazado || $estado === 'Observado' ? 'alert-warning' : 'alert-info' }} mt-3 mb-0">
                        <div class="fw-semibold mb-1"><i class="bi bi-chat-left-text me-1"></i>Respuesta de la institución</div>
                        <div style="white-space: pre-line;">{{ $resultado->respuesta }}</div>
                    </div>
                @endif

                @if ($estado === 'Observado')
                    <p class="small text-muted mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Para subsanar la observación, presenta un nuevo documento en
                        <a href="{{ route('mesa.create') }}">Mesa de Partes</a> indicando en el asunto el número {{ $resultado->codigo }}.
                    </p>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
