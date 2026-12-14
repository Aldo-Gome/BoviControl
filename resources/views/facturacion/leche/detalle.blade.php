@extends('base')
@section('titulo', 'Entrega semanal de leche')
@section('contenido')
    <a href="{{ route('facturacion.leche.index') }}">← Entregas semanales</a>
    <h1>Entrega semanal de leche</h1>
    <section>
        @php($cierre = \Carbon\CarbonImmutable::parse($semanal->fecha_cierre))
        <p>Período del {{ $cierre->subDays(7)->format('d/m/Y') }} al {{ $cierre->subDay()->format('d/m/Y') }}.</p>
        <p>Sábado de entrega, factura y cobro: {{ $cierre->format('d/m/Y') }}.</p>
        <p><strong>{{ $semanal->litros_entregados }} L entregados</strong></p>
        @if($semanal->observacion)<p>{{ $semanal->observacion }}</p>@endif
    </section>
    <section>
        <h2>Facturación</h2>
        @foreach($semanal->facturas as $factura)
            <p><a href="{{ route('facturacion.show', $factura) }}">{{ $factura->numero_factura ?? 'Borrador #'.$factura->id }}</a>
                · {{ $factura->estado }}</p>
        @endforeach
        @if($puedeFacturar && $semanal->facturas->every(fn ($factura) => $factura->estado === 'ANULADA'))
            <form class="rejilla" method="post" action="{{ route('facturacion.leche.facturar', $semanal) }}">
                @csrf
                <label>Comprador<select name="cliente_id" required>
                    <option value="">Selecciona</option>
                    @foreach($clientes as $cliente)
                        <option value="{{ $cliente->id }}" @selected(old('cliente_id') == $cliente->id)>{{ $cliente->nombre }}</option>
                    @endforeach
                </select></label>
                <label>Serie<select name="serie_facturacion_id" required>
                    <option value="">Selecciona</option>
                    @foreach($series as $serie)
                        <option value="{{ $serie->id }}" @selected(old('serie_facturacion_id') == $serie->id)>{{ $serie->prefijo }}</option>
                    @endforeach
                </select></label>
                <label>Producto de leche<select name="producto_id" required>
                    <option value="">Selecciona</option>
                    @foreach($productos as $producto)
                        <option value="{{ $producto->id }}" @selected(old('producto_id') == $producto->id)>{{ $producto->nombre }} · HNL {{ $producto->precio }} por litro</option>
                    @endforeach
                </select></label>
                <label>Precio por litro, si difiere del catálogo<input name="precio_unitario" inputmode="decimal" value="{{ old('precio_unitario') }}"></label>
                <label>Tasa de impuesto (0–1, opcional)<input name="tasa_impuesto" inputmode="decimal" value="{{ old('tasa_impuesto') }}"></label>
                <button>Crear borrador de leche</button>
            </form>
        @endif
    </section>
    <section>
        <h2>Ordeños de origen</h2>
        @foreach($semanal->ordenos as $ordeno)
            <p>{{ $ordeno->fecha }} · {{ $ordeno->turno }} · {{ $ordeno->pivot->litros }} L del registro #{{ $ordeno->id }}</p>
        @endforeach
    </section>
@endsection
