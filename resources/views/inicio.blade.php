@extends('base')
@section('titulo', 'Inicio')
@section('contenido')
    <section>
        <small>{{ auth()->user()->rol->nombre }}</small>
        <h1>Hola, {{ auth()->user()->name }}</h1>
        <p>Sesión iniciada como <strong>{{ auth()->user()->username }}</strong></p>
        @can('administrar', App\Models\User::class)
            <a class="boton" href="{{ route('usuarios') }}">Usuarios y auditoría</a>
        @endcan
    </section>
@endsection
