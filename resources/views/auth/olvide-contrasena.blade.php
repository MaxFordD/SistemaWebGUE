@extends('layouts.app')

@section('title', 'Recuperar contraseña')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
<div class="py-4 py-md-5">
    <div class="card shadow border-0 mx-auto" style="max-width: 440px;">
        <div class="card-body p-4">
            <div class="text-center mb-3">
                <i class="bi bi-key-fill text-primary" style="font-size: 2.2rem;"></i>
                <h1 class="h4 mt-2 mb-1">¿Olvidaste tu contraseña?</h1>
                <p class="text-muted small mb-0">
                    Escribe tu nombre de usuario o el correo registrado y te enviaremos un enlace para crear una nueva.
                </p>
            </div>

            {{-- Los mensajes (enviado / error) se muestran arriba con el aviso general del sitio --}}
            <form method="POST" action="{{ route('password.enviar') }}">
                @csrf
                <div class="mb-3">
                    <label for="identificador" class="form-label">Usuario o correo</label>
                    <input type="text" id="identificador" name="identificador" class="form-control"
                           value="{{ old('identificador') }}" required maxlength="100" autocomplete="username" autofocus>
                </div>
                <button type="submit" class="btn btn-login w-100 py-2">
                    <i class="bi bi-envelope me-1"></i>Enviar enlace
                </button>
            </form>

            <div class="text-center mt-3 small">
                <a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Volver a iniciar sesión</a>
            </div>
            <p class="text-muted small text-center mt-3 mb-0">
                ¿No tienes un correo registrado? Pide al Administrador del sistema que restablezca tu contraseña.
            </p>
        </div>
    </div>
</div>
@endsection
