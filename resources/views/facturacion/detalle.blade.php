@extends('base')
@section('titulo', 'Facturación · ' . ($factura->numero_factura ?: 'Borrador #' . $factura->id))
@section('contenido')
    <a href="{{ route('facturacion.index') }}">← Facturación</a>
    <h1>{{ $factura->numero_factura ?: 'Borrador de factura #' . $factura->id }}</h1>
    <section>
        <p><strong>{{ ucfirst(strtolower($factura->estado)) }}</strong>
            · Serie {{ $factura->serie?->prefijo }}
            · Cliente: {{ $factura->cliente_nombre ?: $factura->cliente?->nombre }}
            @if($factura->cliente_documento) ({{ $factura->cliente_documento }}) @endif
            · Moneda: {{ $factura->moneda }}</p>
        @if($factura->emitido_at)
            <p>Emitida el {{ \Carbon\CarbonImmutable::parse($factura->emitido_at, 'UTC')->setTimezone(config('bovicontrol.zona', 'America/Tegucigalpa'))->format('d/m/Y H:i:s') }} (hora de la finca).</p>
        @endif
        <p>Subtotal: {{ $factura->moneda }} {{ $factura->subtotal }}
            · Descuento: {{ $factura->moneda }} {{ $factura->descuento }}
            · Impuesto: {{ $factura->moneda }} {{ $factura->impuesto }}
            · <strong>Total: {{ $factura->moneda }} {{ $factura->total }}</strong></p>
        @if($factura->estado === 'BORRADOR')
            <div class="acciones">
                <a class="boton" href="{{ route('facturacion.editar', $factura) }}">Editar borrador</a>
                @if($detalles->isNotEmpty())
                    <form method="post" action="{{ route('facturacion.emitir', $factura) }}">
                        @csrf
                        <input type="hidden" name="clave_emision" value="{{ old('clave_emision', (string) Illuminate\Support\Str::uuid()) }}">
                        <button>Emitir factura</button>
                    </form>
                @endif
            </div>
        @endif
    </section>
    <section>
        <h2>Líneas</h2>
        @forelse($detalles as $detalle)
            <p><strong>{{ $detalle->producto_codigo }}</strong> · {{ $detalle->descripcion }}
                · {{ $detalle->cantidad }} {{ $detalle->unidad_codigo }} × {{ $factura->moneda }} {{ $detalle->precio_unitario }}
                · Desc. {{ $detalle->descuento }} · Imp. {{ $detalle->impuesto }}
                · <strong>{{ $factura->moneda }} {{ $detalle->total }}</strong>
                @if($detalle->animal_arete) · Arete {{ $detalle->animal_arete }} @endif
                @if($detalle->entrega_leche_id) · Entrega #{{ $detalle->entrega_leche_id }} ({{ $detalle->entrega_fecha }} {{ $detalle->entrega_turno }}) @endif</p>
        @empty
            <p>Agrega al menos una línea antes de emitir.</p>
        @endforelse
    </section>
@endsection
