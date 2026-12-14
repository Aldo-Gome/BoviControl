@extends('base')
@section('titulo', 'Producción lechera · Entrega #' . $entrega->id)
@section('contenido')
    <a href="{{ route('leche.index') }}">← Producción lechera</a>
    <h1>Entrega de leche #{{ $entrega->id }}</h1>
    <section>
        <p><strong>{{ ucfirst(strtolower($entrega->estado)) }}</strong>
            · {{ $entrega->lote?->nombre }}
            · {{ $entrega->fecha }} · Turno {{ $entrega->turno }} (corte {{ $corteLocal }} hora de la finca)</p>
        <p>Producción total: <strong>{{ $resumen['produccion'] }} L</strong>
            · Aplicados: {{ $resumen['litros_aplicados'] }} L
            · Disponibles: <strong>{{ $resumen['litros_disponibles'] }} L</strong></p>
        @if($entrega->estado === 'BORRADOR')
            <div class="acciones">
                <a class="boton" href="{{ route('leche.editar', $entrega) }}">Editar borrador</a>
                @if($detalles->isNotEmpty())
                    <form method="post" action="{{ route('leche.confirmar', $entrega) }}">
                        @csrf
                        <input type="hidden" name="clave_confirmacion" value="{{ old('clave_confirmacion', (string) Illuminate\Support\Str::uuid()) }}">
                        <button>Confirmar entrega</button>
                    </form>
                @endif
            </div>
        @endif
    </section>
    <section>
        <h2>Detalles por vaca</h2>
        @forelse($detalles as $detalle)
            <p><strong>{{ $detalle->arete }}</strong>
                @if($detalle->alias) ({{ $detalle->alias }}) @endif
                · {{ \Brick\Math\BigDecimal::of((string) $detalle->litros_producidos)->toScale(6) }} L</p>
        @empty
            <p>Agrega al menos un detalle para confirmar la entrega.</p>
        @endforelse
    </section>
@endsection
