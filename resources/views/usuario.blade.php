@extends('base')
@section('titulo', 'Detalle de cuenta')
@section('contenido')
    <a href="{{ route('usuarios') }}">← Usuarios y auditoría</a>
    <h1>{{ $usuario->name }}</h1>
    <section>
        <h2>Detalle de cuenta</h2>
        <dl class="ficha">
            <div><dt>Usuario</dt><dd>{{ $usuario->username }}</dd></div>
            <div><dt>Correo</dt><dd>{{ $usuario->email }}</dd></div>
            <div><dt>Estado de la cuenta</dt><dd>{{ $usuario->estado ? 'Activa' : 'Inactiva' }}</dd></div>
            <div><dt>Rol</dt><dd>{{ $usuario->rol->nombre }} ({{ $usuario->rol->codigo }})</dd></div>
            <div><dt>Estado del rol</dt><dd>{{ $usuario->rol->estado ? 'Activo' : 'Inactivo' }}</dd></div>
        </dl>
    </section>
@endsection
