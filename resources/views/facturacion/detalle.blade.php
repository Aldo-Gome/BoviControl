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
        @if($factura->entregaSemanal)
            <p><a href="{{ route('facturacion.leche.show', $factura->entregaSemanal) }}">Entrega semanal del {{ $factura->entregaSemanal->fecha_cierre }}</a></p>
        @endif
        @if($factura->emitido_at)
            <p>Emitida el {{ \Carbon\CarbonImmutable::parse($factura->emitido_at, 'UTC')->setTimezone(config('bovicontrol.zona', 'America/Tegucigalpa'))->format('d/m/Y H:i:s') }} (hora de la finca).</p>
        @endif
        <p>Subtotal: {{ $factura->moneda }} {{ $factura->subtotal }}
            · Descuento: {{ $factura->moneda }} {{ $factura->descuento }}
            · Impuesto: {{ $factura->moneda }} {{ $factura->impuesto }}
            · <strong>Total: {{ $factura->moneda }} {{ $factura->total }}</strong></p>
        @if($factura->estado === 'EMITIDA')
            <p>Condición: <strong>{{ ucfirst(strtolower($cartera['estado_pago'])) }}</strong>
                · Cobros netos: {{ $factura->moneda }} {{ $cartera['cobros_netos'] }}
                · Saldo pendiente: <strong>{{ $factura->moneda }} {{ $cartera['saldo_pendiente'] }}</strong></p>
        @endif
        @if($factura->estado === 'ANULADA')
            <p>Anulada el {{ \Carbon\CarbonImmutable::parse($factura->anulado_at, 'UTC')->setTimezone(config('bovicontrol.zona', 'America/Tegucigalpa'))->format('d/m/Y H:i:s') }} (hora de la finca).</p>
            <p>Motivo de anulación: {{ $factura->motivo_anulacion }}</p>
        @endif
        @if($factura->estado === 'BORRADOR')
            <div class="acciones">
                @unless($factura->entregaSemanal)
                    <a class="boton" href="{{ route('facturacion.editar', $factura) }}">Editar borrador</a>
                @endunless
                @if($detalles->isNotEmpty() && $puedeOperarSemana)
                    <form method="post" action="{{ route('facturacion.emitir', $factura) }}">
                        @csrf
                        <input type="hidden" name="clave_emision" value="{{ old('clave_emision', (string) Illuminate\Support\Str::uuid()) }}">
                        <button>Emitir factura</button>
                    </form>
                @endif
            </div>
            <details @if($errors->has('motivo')) open @endif>
                <summary>Anular borrador</summary>
                <form method="post" class="acciones" action="{{ route('facturacion.anular', $factura) }}">
                    @csrf
                    <label>Motivo de anulación<input name="motivo" required maxlength="255" value="{{ old('motivo') }}"></label>
                    <button>Anular borrador</button>
                </form>
            </details>
        @endif
        @can('administrar', App\Models\Factura::class)
            @if($factura->estado === 'EMITIDA' && $cartera['cobros_netos'] === '0.00')
                <details @if($errors->has('motivo')) open @endif>
                    <summary>Anular factura emitida</summary>
                    <p>Libera leche aplicada y retorna animales vendidos a estado activo.</p>
                    <form method="post" class="rejilla" action="{{ route('facturacion.anular', $factura) }}">
                        @csrf
                        <label>Motivo de anulación<input name="motivo" required maxlength="255" value="{{ old('motivo') }}"></label>
                        @if($detalles->where('tipo', 'GANADO')->isNotEmpty())
                            <label>Lote de retorno (opcional)<select name="lote_retorno_id">
                                <option value="">Sin asignar lote</option>
                                @foreach($lotes as $lote)
                                    <option value="{{ $lote->id }}">{{ $lote->nombre }}</option>
                                @endforeach
                            </select></label>
                        @endif
                        <button>Anular factura</button>
                    </form>
                </details>
            @endif
        @endcan
    </section>
    @if($factura->estado === 'EMITIDA' && $cartera['saldo_pendiente'] !== '0.00' && $puedeOperarSemana)
        <section>
            <h2>Registrar cobro</h2>
            <form method="post" class="rejilla" action="{{ route('facturacion.pagos.store', $factura) }}">
                @csrf
                <input type="hidden" name="clave_operacion" value="{{ old('clave_operacion', (string) Illuminate\Support\Str::uuid()) }}">
                <label>Método de pago<select name="metodo_pago_id" required>
                    @foreach($metodos as $metodo)
                        <option value="{{ $metodo->id }}">{{ $metodo->nombre }}</option>
                    @endforeach
                </select></label>
                <label>Monto ({{ $factura->moneda }})<input name="monto" inputmode="decimal" required value="{{ old('monto', $cartera['saldo_pendiente']) }}"></label>
                <label>Referencia<input name="referencia" maxlength="100" value="{{ old('referencia') }}"></label>
                <button>Registrar cobro</button>
            </form>
        </section>
    @endif
    @if($pagos->isNotEmpty())
        <section>
            <h2>Pagos y reversos</h2>
            @foreach($pagos as $pago)
                <p><strong>{{ $pago->tipo }}</strong> · {{ $pago->metodo?->nombre }} · {{ $factura->moneda }} {{ $pago->monto }}
                    @if($pago->referencia) · Ref. {{ $pago->referencia }} @endif
                    @if($pago->motivo) · Motivo: {{ $pago->motivo }} @endif</p>
                @can('administrar', App\Models\Factura::class)
                    @if($factura->estado === 'EMITIDA' && $pago->tipo === 'COBRO' && ! $revertidos->has($pago->id))
                        <details>
                            <summary>Revertir cobro #{{ $pago->id }}</summary>
                            <form method="post" class="rejilla" action="{{ route('facturacion.pagos.revertir', [$factura, $pago]) }}">
                                @csrf
                                <input type="hidden" name="clave_operacion" value="{{ (string) Illuminate\Support\Str::uuid() }}">
                                <label>Motivo<input name="motivo" required maxlength="255"></label>
                                <label>Referencia de reembolso<input name="referencia" maxlength="100"></label>
                                <button>Revertir cobro</button>
                            </form>
                        </details>
                    @endif
                @endcan
            @endforeach
        </section>
    @endif
    <section>
        <h2>Líneas</h2>
        @forelse($detalles as $detalle)
            <p><strong>{{ $detalle->producto_codigo }}</strong> · {{ $detalle->descripcion }}
                · {{ \Brick\Math\BigDecimal::of((string) $detalle->cantidad)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} {{ $detalle->unidad_codigo }} × {{ $factura->moneda }} {{ \Brick\Math\BigDecimal::of((string) $detalle->precio_unitario)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }}
                · Desc. {{ $detalle->descuento }} · Imp. {{ $detalle->impuesto }}
                · <strong>{{ $factura->moneda }} {{ $detalle->total }}</strong>
                @if($detalle->animal_arete) · Arete {{ $detalle->animal_arete }} @endif
                @if($detalle->entrega_leche_id) · Entrega #{{ $detalle->entrega_leche_id }} ({{ $detalle->entrega_fecha }} {{ $detalle->entrega_turno }}) @endif</p>
        @empty
            <p>Agrega al menos una línea antes de emitir.</p>
        @endforelse
    </section>
@endsection
