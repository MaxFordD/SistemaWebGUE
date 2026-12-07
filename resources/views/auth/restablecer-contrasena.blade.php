@extends('layouts.app')

@section('title', 'Nueva contraseña')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
<div class="py-4 py-md-5">
    <div class="card shadow border-0 mx-auto" style="max-width: 440px;">
        <div class="card-body p-4">
            <div class="text-center mb-3">
                <i class="bi bi-shield-lock-fill text-primary" style="font-size: 2.2rem;"></i>
                <h1 class="h4 mt-2 mb-1">Crea tu nueva contraseña</h1>
                <p class="text-muted small mb-0">Mínimo 6 caracteres. Este enlace solo se puede usar una vez.</p>
            </div>

            <form method="POST" action="{{ route('password.actualizar', $token) }}">
                @csrf
                <div class="mb-3">
                    <label for="contrasena_nueva" class="form-label">Nueva contraseña</label>
                    <input type="password" id="contrasena_nueva" name="contrasena_nueva" class="form-control"
                           required minlength="6" autocomplete="new-password" autofocus>
                </div>
                <div class="mb-3">
                    <label for="contrasena_nueva_confirmation" class="form-label">Repite la contraseña</label>
                    <input type="password" id="contrasena_nueva_confirmation" name="contrasena_nueva_confirmation"
                           class="form-control" required minlength="6" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-login w-100 py-2">
                    <i class="bi bi-check2-circle me-1"></i>Guardar contraseña
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
