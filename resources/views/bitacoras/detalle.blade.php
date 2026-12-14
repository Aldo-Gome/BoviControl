@extends('base')
@section('titulo', $tipo->titulo().' · Bitácora')
@section('contenido')
    <a href="{{ route('bitacoras.index', $tipo) }}">← {{ $tipo->titulo() }}</a>
    <h1>{{ $tipo->titulo() }} · Bitácora #{{ $bitacora->id }}</h1>
    <section>
        <p><strong>{{ ucfirst(strtolower($bitacora->estado)) }}</strong> · {{ $referencia->nombre }} · {{ $fecha->format('d/m/Y H:i:s') }} (hora de la finca)</p>
        @if($bitacora->observacion)<p>{{ $bitacora->observacion }}</p>@endif
        @if($bitacora->estado === 'BORRADOR')
            <div class="acciones">
                <a class="boton" href="{{ route('bitacoras.editar', [$tipo, $bitacora->id]) }}">Editar borrador</a>
                @if($detalles->isNotEmpty())
                    <form method="post" action="{{ route('bitacoras.confirmar', [$tipo, $bitacora->id]) }}">
                        @csrf
                        <input type="hidden" name="clave_confirmacion" value="{{ old('clave_confirmacion', (string) Illuminate\Support\Str::uuid()) }}">
                        <button>Confirmar bitácora</button>
                    </form>
                @endif
            </div>
        @endif
        @if($bitacora->estado === 'ANULADA')
            <p>Anulada el {{ \Carbon\CarbonImmutable::parse($bitacora->anulado_at, 'UTC')->setTimezone(App\Services\Bitacoras::ZONA)->format('d/m/Y H:i:s') }} (hora de la finca).</p>
            <p>Motivo de anulación: {{ $bitacora->motivo_anulacion }}</p>
        @endif
        @can('administrar', App\Models\Bitacora::class)
            @if($bitacora->estado === 'CONFIRMADA')
                <details @if($errors->has('motivo')) open @endif>
                    <summary>Anular bitácora confirmada</summary>
                    <p>Se conservarán los detalles y se devolverán a bodega las cantidades consumidas.</p>
                    <form method="post" class="acciones" action="{{ route('bitacoras.anular', [$tipo, $bitacora->id]) }}">
                        @csrf
                        <label>Motivo de anulación<input name="motivo" required maxlength="255" value="{{ old('motivo') }}"></label>
                        <button>Anular bitácora</button>
                    </form>
                </details>
            @endif
        @endcan
    </section>
    <section>
        <h2>Detalles</h2>
        @forelse($detalles as $detalle)
            <p><strong>{{ $detalle->arete }}</strong>
                @if($detalle->insumo_id) · {{ $detalle->insumo }} · {{ \Brick\Math\BigDecimal::of((string) $detalle->cantidad_stock)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} {{ $detalle->unidad }}
                @else · Sin consumo de insumo @endif
                @if($detalle->proxima_aplicacion ?? null) · Seguimiento {{ $detalle->proxima_aplicacion }} @endif
                @if($detalle->observacion ?? null) · {{ $detalle->observacion }} @endif</p>
        @empty
            <p>Agrega al menos un detalle para confirmar la bitácora.</p>
        @endforelse
    </section>
@endsection
