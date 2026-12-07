@extends('errors.layout')
@section('codigo', '503')
@section('titulo', 'Sitio en mantenimiento')
@section('mensaje', 'Estamos realizando mejoras en el sistema. Vuelve a intentarlo en unos minutos.')
@section('acciones')
    <a href="/" class="btn btn-primario">Reintentar</a>
@endsection
