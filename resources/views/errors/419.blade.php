@extends('errors.layout')
@section('codigo', '419')
@section('titulo', 'La página expiró')
@section('mensaje', 'Por seguridad, la sesión del formulario venció porque pasó mucho tiempo sin enviarlo. Vuelve atrás, recarga la página (F5) e inténtalo otra vez.')
@section('acciones')
    <button type="button" class="btn btn-primario" onclick="history.back()">Volver al formulario</button>
    <a href="/" class="btn btn-secundario">Ir al inicio</a>
@endsection
