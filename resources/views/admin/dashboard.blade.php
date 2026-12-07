@extends('layouts.app')

@section('title', 'Panel de Administración')

@push('styles')
<style>
    .dash-head-date { font-size: .85rem; }
    .kpi-card {
        border: 1px solid rgba(0,0,0,.06);
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(0,0,0,.05);
        transition: transform .15s ease, box-shadow .15s ease;
        color: inherit;
        text-decoration: none;
    }
    a.kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,.09); }
    .kpi-icon {
        width: 52px; height: 52px;
        border-radius: 14px;
        display: inline-flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        background-color: color-mix(in srgb, currentColor 14%, transparent);
    }
    .kpi-icon .bi { font-size: 1.55rem; line-height: 1; }
    .kpi-value { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
    .kpi-label { font-size: .8rem; color: var(--bs-secondary-color); }
    .shortcut-btn {
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: .35rem; padding: .9rem .5rem; height: 100%;
        border: 1px solid rgba(0,0,0,.08); border-radius: 12px;
        background: #fff; color: #333; text-decoration: none; text-align: center;
        font-size: .85rem; font-weight: 500;
        transition: background .15s ease, border-color .15s ease, color .15s ease;
    }
    .shortcut-btn .bi { font-size: 1.5rem; color: #7a1a0c; }
    .shortcut-btn:hover { background: #7a1a0c; border-color: #7a1a0c; color: #fff; }
    .shortcut-btn:hover .bi { color: #fff; }
    .dash-card-header { display: flex; align-items: center; gap: .5rem; }
    .dash-card-header .bi { color: #7a1a0c; font-size: 1.1rem; }
    .asis-progress { height: 10px; border-radius: 6px; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- === HEADER === --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 border-bottom pb-2">
        <h1 class="h4 fw-bold mb-0 text-primary">
            <i class="bi bi-speedometer2 me-2"></i>
            Panel de Administración
        </h1>
        <span class="text-muted dash-head-date">
            <i class="bi bi-calendar3 me-1"></i>
            {{ ucfirst(now('America/Lima')->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY')) }}
        </span>
    </div>

    {{-- === ALERTAS === --}}
    @php
        $noLeidos = (int)($stats->mensajes_no_leidos ?? 0);
    @endphp

    @if ($can['mesa'] && $mpTotalPendientes > 0)
        <div class="alert alert-warning d-flex align-items-center shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div class="flex-grow-1">
                <strong>Atención:</strong> {{ $mpTotalPendientes }} documento(s) de Mesa de Partes están pendientes de revisión.
            </div>
            <a href="{{ route('admin.mesa.index') }}" class="btn btn-sm btn-warning ms-2">Revisar</a>
        </div>
    @endif

    @if ($noLeidos > 0)
        <div class="alert alert-info d-flex align-items-center shadow-sm">
            <i class="bi bi-envelope-fill me-2 fs-5"></i>
            <div>Tienes <strong>{{ $noLeidos }}</strong> mensaje(s) sin leer.</div>
        </div>
    @endif

    {{-- === ATAJOS RÁPIDOS (según permisos) === --}}
    @php
        $atajos = [];
        if ($can['registrar']) $atajos[] = ['route' => route('admin.asistencia.index'),               'icon' => 'bi-qr-code-scan',     'label' => 'Registrar asistencia'];
        if ($can['reportes'])  $atajos[] = ['route' => route('admin.asistencia.historial-seccion'),   'icon' => 'bi-bar-chart-line',   'label' => 'Historial y reportes'];
        if ($can['alumnos'])   $atajos[] = ['route' => route('admin.alumnos.index'),                  'icon' => 'bi-mortarboard',      'label' => 'Alumnos'];
        if ($can['noticias'])  $atajos[] = ['route' => route('noticias.create'),                      'icon' => 'bi-plus-circle',      'label' => 'Crear noticia'];
        if ($can['mesa'])      $atajos[] = ['route' => route('admin.mesa.index'),                     'icon' => 'bi-inbox',            'label' => 'Mesa de Partes'];
        if ($can['configurar'])$atajos[] = ['route' => route('admin.asistencia.dias-no-habiles.index'),'icon' => 'bi-calendar-x',      'label' => 'Días no hábiles'];
        if ($can['bitacora'])  $atajos[] = ['route' => route('admin.bitacora.index'),                 'icon' => 'bi-clock-history',    'label' => 'Bitácora'];
        $atajos[] = ['route' => route('perfil.contrasena'), 'icon' => 'bi-key', 'label' => 'Cambiar contraseña'];
    @endphp

    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-xl-6 g-2 mb-4">
        @foreach ($atajos as $a)
            <div class="col">
                <a href="{{ $a['route'] }}" class="shortcut-btn">
                    <i class="bi {{ $a['icon'] }}"></i>
                    <span>{{ $a['label'] }}</span>
                </a>
            </div>
        @endforeach
    </div>

    {{-- === ASISTENCIA DE HOY === --}}
    @if ($can['asistencia'] && $asistencia)
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold dash-card-header">
                <i class="bi bi-calendar-check"></i> Asistencia de hoy
                <span class="ms-auto small fw-normal text-muted">{{ $asistencia->fecha->format('d/m/Y') }}</span>
            </div>
            <div class="card-body">
                @if ($asistencia->motivoNoHabil)
                    <div class="alert alert-secondary d-flex align-items-center mb-3">
                        <i class="bi bi-calendar-x me-2 fs-5"></i>
                        <div>Hoy no hay clases: <strong>{{ $asistencia->motivoNoHabil }}</strong>.</div>
                    </div>
                @endif

                @php
                    $asisKpis = [
                        ['label' => 'Alumnos activos', 'value' => $asistencia->alumnosActivos,          'icon' => 'bi-people-fill',           'color' => 'primary'],
                        ['label' => 'Asistieron',      'value' => $asistencia->conteo['Asistio'],     'icon' => 'bi-check-circle-fill',     'color' => 'success'],
                        ['label' => 'Tardanzas',       'value' => $asistencia->conteo['Tardanza'],    'icon' => 'bi-alarm-fill',            'color' => 'warning'],
                        ['label' => 'Faltas',          'value' => $asistencia->conteo['Falta'],       'icon' => 'bi-x-circle-fill',         'color' => 'danger'],
                        ['label' => 'Justificadas',    'value' => $asistencia->conteo['Justificada'], 'icon' => 'bi-file-earmark-check-fill','color' => 'info'],
                    ];
                @endphp
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
                    @foreach ($asisKpis as $k)
                        <div class="col">
                            <div class="kpi-card h-100 p-3 d-flex align-items-center gap-3">
                                <div class="kpi-icon text-{{ $k['color'] }}">
                                    <i class="bi {{ $k['icon'] }}"></i>
                                </div>
                                <div>
                                    <div class="kpi-value">{{ (int) $k['value'] }}</div>
                                    <div class="kpi-label">{{ $k['label'] }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex justify-content-between small mb-1">
                    <span>Avance del registro</span>
                    <span><strong>{{ $asistencia->registrados }}</strong> de {{ $asistencia->alumnosActivos }} ({{ $asistencia->porcentaje }}%)</span>
                </div>
                <div class="progress asis-progress mb-3" role="progressbar" aria-label="Avance del registro de asistencia"
                     aria-valuenow="{{ $asistencia->porcentaje }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-success" style="width: {{ min(100, $asistencia->porcentaje) }}%"></div>
                </div>

                <div class="row g-3">
                    @unless ($asistencia->motivoNoHabil)
                        <div class="col-12 {{ $can['reportes'] ? 'col-lg-6' : '' }}">
                            <h2 class="h6 fw-semibold mb-2">
                                <i class="bi bi-hourglass-split text-warning me-1"></i>
                                Secciones sin registrar hoy
                                <span class="badge bg-secondary ms-1">{{ $asistencia->seccionesPendientes->count() }}</span>
                            </h2>
                            @if ($asistencia->seccionesPendientes->isEmpty())
                                <div class="text-success small"><i class="bi bi-check2-all me-1"></i>Todas las secciones ya registraron asistencia.</div>
                            @else
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($asistencia->seccionesPendientes as $s)
                                        @if ($can['registrar'])
                                            <a href="{{ route('admin.asistencia.index', ['seccion_id' => $s->seccion_id]) }}"
                                               class="btn btn-sm btn-outline-secondary" title="{{ $s->nivel }} - Turno {{ $s->turno }}">
                                                {{ $s->grado }} "{{ $s->seccion }}" <small class="opacity-75">· {{ $s->nivel === 'Primaria' ? 'Prim.' : 'Sec.' }}</small>
                                            </a>
                                        @else
                                            <span class="badge text-bg-light border">{{ $s->grado }} "{{ $s->seccion }}" <small class="opacity-75">· {{ $s->nivel === 'Primaria' ? 'Prim.' : 'Sec.' }}</small></span>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endunless

                    @if ($can['reportes'])
                        <div class="col-12 {{ $asistencia->motivoNoHabil ? '' : 'col-lg-6' }}">
                            <h2 class="h6 fw-semibold mb-2">
                                <i class="bi bi-exclamation-octagon text-danger me-1"></i>
                                Alumnos en alerta este mes
                                <span class="small fw-normal text-muted">({{ $asistencia->umbral }}+ faltas/tardanzas)</span>
                            </h2>
                            @if ($asistencia->alertas->isEmpty())
                                <div class="text-muted small">Ningún alumno alcanza el umbral este mes.</div>
                            @else
                                <ul class="list-group list-group-flush small">
                                    @foreach ($asistencia->alertas as $al)
                                        <li class="list-group-item px-0 d-flex align-items-center gap-2">
                                            <a href="{{ route('admin.asistencia.historial-alumno', $al->alumno_id) }}" class="text-decoration-none text-dark flex-grow-1">
                                                {{ $al->apellidos }}, {{ $al->nombres }}
                                                <span class="text-muted">— {{ $al->grado }} "{{ $al->seccion }}"</span>
                                            </a>
                                            <span class="badge bg-danger" title="Faltas">{{ (int) $al->faltas }} F</span>
                                            <span class="badge bg-warning text-dark" title="Tardanzas">{{ (int) $al->tardanzas }} T</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- === KPIs DEL SISTEMA === --}}
    @if ($can['sistema'] || $can['noticias'])
        @php
            $kpis = [];
            if ($can['sistema']) {
                $kpis[] = ['label' => 'Usuarios activos', 'value' => $stats->usuarios_activos ?? 0, 'icon' => 'bi-person-check-fill', 'color' => 'primary', 'route' => route('admin.usuarios.index')];
                $kpis[] = ['label' => 'Personas activas', 'value' => $stats->personas_activas ?? 0, 'icon' => 'bi-person-vcard-fill', 'color' => 'success', 'route' => route('admin.personas.index')];
                $kpis[] = ['label' => 'Roles activos',    'value' => $stats->roles_activos ?? 0,    'icon' => 'bi-shield-lock-fill',  'color' => 'warning', 'route' => route('admin.roles.index')];
            }
            if ($can['noticias']) {
                $kpis[] = ['label' => 'Noticias activas', 'value' => $stats->noticias_activas ?? 0,      'icon' => 'bi-newspaper',      'color' => 'info',   'route' => route('noticias.index')];
                $kpis[] = ['label' => 'Publicaciones',    'value' => $stats->publicaciones_activas ?? 0, 'icon' => 'bi-megaphone-fill', 'color' => 'danger', 'route' => null];
            }
        @endphp

        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
            @foreach ($kpis as $k)
                <div class="col">
                    @if ($k['route'])
                        <a href="{{ $k['route'] }}" class="kpi-card h-100 p-3 d-flex align-items-center gap-3 bg-white">
                    @else
                        <div class="kpi-card h-100 p-3 d-flex align-items-center gap-3 bg-white">
                    @endif
                        <div class="kpi-icon text-{{ $k['color'] }}">
                            <i class="bi {{ $k['icon'] }}"></i>
                        </div>
                        <div>
                            <div class="kpi-value">{{ (int) $k['value'] }}</div>
                            <div class="kpi-label">{{ $k['label'] }}</div>
                        </div>
                    @if ($k['route'])
                        </a>
                    @else
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- === SECCIONES PRINCIPALES === --}}
    @if ($can['noticias'] || $can['mesa'])
    <div class="row g-4">

        {{-- === Últimas noticias === --}}
        @if ($can['noticias'])
        <div class="col-12 {{ $can['mesa'] ? 'col-lg-6' : '' }}">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold dash-card-header">
                    <i class="bi bi-newspaper"></i> Últimas Noticias
                </div>
                <div class="card-body">
                    @forelse ($ultimasNoticias as $n)
                        @php
                            try {
                                $f = is_string($n->fecha_publicacion)
                                    ? \Carbon\Carbon::parse($n->fecha_publicacion)
                                    : $n->fecha_publicacion;
                            } catch (\Throwable $e) {
                                $f = null;
                            }
                        @endphp

                        <div class="mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between gap-2">
                                <a href="{{ route('noticias.show', $n->noticia_id) }}"
                                   class="fw-semibold text-decoration-none text-dark">
                                    {{ $n->titulo }}
                                </a>
                                <small class="text-muted text-nowrap">
                                    {{ $f ? $f->setTimezone('America/Lima')->format('d/m/Y H:i') : Str::substr((string)$n->fecha_publicacion, 0, 16) }}
                                </small>
                            </div>
                            <div class="small text-muted">
                                <i class="bi bi-person me-1"></i>{{ $n->autor ?? $n->nombre_usuario ?? 'Autor' }}
                            </div>
                        </div>
                    @empty
                        <div class="text-muted">Sin registros.</div>
                    @endforelse
                </div>
                <div class="card-footer bg-white">
                    <a href="{{ route('noticias.index') }}" class="btn btn-sm btn-outline-secondary">
                        Ver todas <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        @endif

        {{-- === MESA DE PARTES === --}}
        @if ($can['mesa'])
        <div class="col-12 {{ $can['noticias'] ? 'col-lg-6' : '' }}">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold dash-card-header">
                    <i class="bi bi-inbox"></i> Mesa de Partes — Pendientes
                    @if ($mpTotalPendientes > 0)
                        <span class="badge bg-danger ms-auto">{{ $mpTotalPendientes }}</span>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if ($mpPendientes->isEmpty())
                        <div class="p-3 text-muted"><i class="bi bi-check2-circle text-success me-1"></i>Sin documentos pendientes.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Remitente</th>
                                        <th>Asunto</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($mpPendientes as $d)
                                        @php
                                            try {
                                                $f = is_string($d->fecha_envio)
                                                    ? \Carbon\Carbon::parse($d->fecha_envio)
                                                    : $d->fecha_envio;
                                            } catch (\Throwable $e) {
                                                $f = null;
                                            }
                                        @endphp
                                        <tr>
                                            <td class="text-nowrap">
                                                {{ $f ? $f->setTimezone('America/Lima')->format('d/m/Y H:i') : Str::substr((string)$d->fecha_envio, 0, 16) }}
                                            </td>
                                            <td>{{ $d->remitente }}</td>
                                            <td>{{ $d->asunto }}</td>
                                            <td class="text-end">
                                                <a href="{{ route('admin.mesa.show', $d->documento_id) }}"
                                                   class="btn btn-sm btn-outline-primary" title="Ver documento" aria-label="Ver documento">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="card-footer bg-white">
                    <a href="{{ route('admin.mesa.index') }}" class="btn btn-sm btn-outline-secondary">
                        Ver todos <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        @endif

    </div>
    @endif
</div>
@endsection
