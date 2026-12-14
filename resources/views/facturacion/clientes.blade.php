@extends('base')
@section('titulo', 'Facturación · Clientes')
@section('contenido')
    <a href="{{ route('facturacion.index') }}">← Facturación</a>
    <h1>Clientes</h1>
    <section>
        <h2>Nuevo cliente</h2>
        <form method="post" class="rejilla" action="{{ route('facturacion.clientes.store') }}">
            @csrf
            <label>Nombre<input name="nombre" required maxlength="150"></label>
            <label>Identidad<input name="identidad" maxlength="25"></label>
            <label>RTN<input name="rtn" maxlength="25"></label>
            <label>Teléfono<input name="telefono" maxlength="25"></label>
            <label>Correo<input type="email" name="email" maxlength="255"></label>
            <label>Dirección<input name="direccion" maxlength="255"></label>
            <button>Registrar cliente</button>
        </form>
    </section>
    <section>
        <h2>Listado</h2>
        @forelse($lista as $cliente)
            <p><strong>{{ $cliente->nombre }}</strong>
                @if($cliente->rtn) · RTN {{ $cliente->rtn }} @endif
                @if($cliente->identidad) · ID {{ $cliente->identidad }} @endif
                · {{ $cliente->estado ? 'Activo' : 'Inactivo' }}</p>
        @empty
            <p>No hay clientes registrados.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
