@extends('errors.layout')
@section('codigo', '403')
@section('titulo', 'Acceso no permitido')
@section('mensaje')
    {{ $exception->getMessage() ?: 'No tienes permiso para ver esta sección.' }}
    Si crees que es un error, comunícate con el Administrador del sistema.
@endsection
