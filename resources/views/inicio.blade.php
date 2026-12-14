@extends('base')
@section('titulo', 'Inicio')
@section('contenido')
    <section>
        <small>{{ auth()->user()->rol->nombre }}</small>
        <h1>Hola, {{ auth()->user()->name }}</h1>
        <p>Sesión iniciada como <strong>{{ auth()->user()->username }}</strong></p>
        @can('registrar', App\Models\Animal::class)
            <a class="boton" href="{{ route('hato') }}">Hato y animales</a>
        @endcan
        @can('operar', App\Models\Lote::class)
            <a class="boton" href="{{ route('lotes.index') }}">Potreros y lotes</a>
        @endcan
        @can('consultar', App\Models\Insumo::class)
            <a class="boton" href="{{ route('insumos.index') }}">Bodega e insumos</a>
        @endcan
        @can('operar', App\Models\Bitacora::class)
            <a class="boton" href="{{ route('bitacoras.index', App\Enums\TipoBitacora::Alimentacion) }}">Alimentación</a>
            <a class="boton" href="{{ route('bitacoras.index', App\Enums\TipoBitacora::Sanidad) }}">Sanidad</a>
        @endcan
        @can('operar', App\Models\EntregaLeche::class)
            <a class="boton" href="{{ route('leche.index') }}">Producción lechera</a>
        @endcan
        @can('operar', App\Models\Factura::class)
            <a class="boton" href="{{ route('facturacion.index') }}">Facturación</a>
        @endcan
        @can('administrar', App\Models\User::class)
            <a class="boton" href="{{ route('usuarios') }}">Usuarios y auditoría</a>
        @endcan
    </section>
    <section>
        <details @if($errors->any()) open @endif>
            <summary>Cambiar mi contraseña</summary>
            <p>Al guardar se cerrarán todas tus sesiones y se revocarán tus tokens de API.</p>
            <form class="rejilla" method="post" action="{{ route('cuenta.clave') }}">
                @csrf
                @method('PATCH')
                <label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>Nueva contraseña (mín. 12 caracteres)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
                <label>Repite la nueva contraseña<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label>
                <button>Actualizar contraseña</button>
            </form>
        </details>
    </section>
@endsection
