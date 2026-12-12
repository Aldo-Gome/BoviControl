@extends('base')
@section('titulo', 'Acceso')
@section('contenido')
    <section class="login">
        <small>Gestión de finca</small>
        <h1>Iniciar sesión</h1>
        <form method="post" action="{{ route('entrar') }}">
            @csrf
            <label>Usuario<input name="username" value="{{ old('username') }}" autocomplete="username" required maxlength="50" autofocus></label>
            <label>Contraseña<input type="password" name="password" autocomplete="current-password" required></label>
            <button>Entrar</button>
        </form>
    </section>
@endsection
