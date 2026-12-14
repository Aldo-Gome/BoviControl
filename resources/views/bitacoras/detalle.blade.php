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
    </section>
    <section>
        <h2>Detalles</h2>
        @forelse($detalles as $detalle)
            <p><strong>{{ $detalle->arete }}</strong>
                @if($detalle->insumo_id) · {{ $detalle->insumo }} · {{ $detalle->cantidad_stock }} {{ $detalle->unidad }}
                @else · Sin consumo de insumo @endif
                @if($detalle->proxima_aplicacion ?? null) · Seguimiento {{ $detalle->proxima_aplicacion }} @endif
                @if($detalle->observacion ?? null) · {{ $detalle->observacion }} @endif</p>
        @empty
            <p>Agrega al menos un detalle para confirmar la bitácora.</p>
        @endforelse
    </section>
@endsection
