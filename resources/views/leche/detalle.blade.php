@extends('base')
@section('titulo', 'Producción lechera · Ordeño #' . $entrega->id)
@section('contenido')
    <a href="{{ route('leche.index') }}">← Producción lechera</a>
    <h1>Registro de ordeño #{{ $entrega->id }}</h1>
    <section>
        <p><strong>{{ ucfirst(strtolower($entrega->estado)) }}</strong>
            · {{ $entrega->loteGanado?->nombre ?? $entrega->lote?->nombre }}
            · {{ $entrega->fecha }} · Turno {{ $entrega->turno }} (corte {{ $corteLocal }} hora de la finca)</p>
        <p>Producción total: <strong>{{ \Brick\Math\BigDecimal::of((string) $resumen['produccion'])->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} L</strong>
            · Aplicados: {{ \Brick\Math\BigDecimal::of((string) $resumen['litros_aplicados'])->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} L
            · Sin facturar: <strong>{{ \Brick\Math\BigDecimal::of((string) $resumen['litros_disponibles'])->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} L</strong></p>
        @if($entrega->estado === 'BORRADOR')
            <div class="acciones">
                <a class="boton" href="{{ route('leche.editar', $entrega) }}">Editar borrador</a>
                @if($detalles->isNotEmpty())
                    <form method="post" action="{{ route('leche.confirmar', $entrega) }}">
                        @csrf
                        <input type="hidden" name="clave_confirmacion" value="{{ old('clave_confirmacion', (string) Illuminate\Support\Str::uuid()) }}">
                        <button>Confirmar ordeño</button>
                    </form>
                @endif
            </div>
        @endif
        @if($entrega->estado === 'ANULADA')
            <p>Anulada el {{ \Carbon\CarbonImmutable::parse($entrega->anulado_at, 'UTC')->setTimezone(config('bovicontrol.zona', 'America/Tegucigalpa'))->format('d/m/Y H:i:s') }} (hora de la finca).</p>
            <p>Motivo de anulación: {{ $entrega->motivo_anulacion }}</p>
        @endif
        @can('administrar', App\Models\EntregaLeche::class)
            @if($entrega->estado === 'CONFIRMADA')
                <details @if($errors->has('motivo')) open @endif>
                    <summary>Anular registro confirmado</summary>
                    <p>Se conservarán los detalles originales y solo procede si no tiene litros facturados.</p>
                    <form method="post" class="acciones" action="{{ route('leche.anular', $entrega) }}">
                        @csrf
                        <label>Motivo de anulación<input name="motivo" required maxlength="255" value="{{ old('motivo') }}"></label>
                        <button>Anular registro</button>
                    </form>
                </details>
            @endif
        @endcan
    </section>
    <section>
        <h2>Detalles por vaca</h2>
        @forelse($detalles as $detalle)
            <p><strong>{{ $detalle->arete }}</strong>
                @if($detalle->alias) ({{ $detalle->alias }}) @endif
                · {{ \Brick\Math\BigDecimal::of((string) $detalle->litros_producidos)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} L</p>
        @empty
            <p>Agrega al menos un detalle para confirmar el ordeño.</p>
        @endforelse
    </section>
@endsection
