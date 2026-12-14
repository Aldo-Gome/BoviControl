@extends('base')
@section('titulo', 'Facturación')
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>Facturación académica</h1>
    <nav class="acciones">
        <a class="boton" href="{{ route('facturacion.nueva') }}">Nuevo borrador</a>
        <a href="{{ route('facturacion.clientes') }}">Clientes</a>
        <a href="{{ route('facturacion.catalogos') }}">Productos, series y métodos</a>
    </nav>
    <section>
        <form class="rejilla" action="{{ route('facturacion.index') }}">
            <label>Buscar<input name="buscar" type="search" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Número o cliente"></label>
            <label>Estado<select name="estado">
                <option value="">Todos</option>
                @foreach(['BORRADOR' => 'Borrador', 'EMITIDA' => 'Emitida', 'ANULADA' => 'Anulada'] as $estado => $nombre)
                    <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ $nombre }}</option>
                @endforeach
            </select></label>
            <label>Cliente<select name="cliente_id">
                <option value="">Todos</option>
                @foreach($clientes as $cliente)
                    <option value="{{ $cliente->id }}" @selected(($filtros['cliente_id'] ?? '') == $cliente->id)>{{ $cliente->nombre }}</option>
                @endforeach
            </select></label>
            <button>Filtrar</button>
        </form>
        @forelse($lista as $factura)
            <p><a href="{{ route('facturacion.show', $factura) }}">{{ $factura->numero_factura ?: 'Borrador #'.$factura->id }}</a>
                · {{ $factura->cliente?->nombre }}
                · {{ $factura->serie?->prefijo }}
                · {{ ucfirst(strtolower($factura->estado)) }}
                · {{ $factura->moneda }} {{ number_format((float) $factura->total, 2, '.', '') }}</p>
        @empty
            <p>No hay facturas para mostrar.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
