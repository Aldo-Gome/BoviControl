@extends('base')
@section('titulo', 'Producción lechera')
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>Producción lechera</h1>
    <nav class="acciones">
        <a class="boton" href="{{ route('leche.nueva') }}">Nueva entrega de leche</a>
    </nav>
    <section>
        <form class="rejilla" action="{{ route('leche.index') }}">
            <label>Lote<select name="lote_id">
                <option value="">Todos</option>
                @foreach($lotes as $lote)
                    <option value="{{ $lote->id }}" @selected(($filtros['lote_id'] ?? '') == $lote->id)>{{ $lote->nombre }}</option>
                @endforeach
            </select></label>
            <label>Turno<select name="turno">
                <option value="">Todos</option>
                @foreach(['AM', 'PM'] as $turno)
                    <option value="{{ $turno }}" @selected(($filtros['turno'] ?? '') === $turno)>{{ $turno }}</option>
                @endforeach
            </select></label>
            <label>Estado<select name="estado">
                <option value="">Todos</option>
                @foreach(['BORRADOR' => 'Borrador', 'CONFIRMADA' => 'Confirmada', 'ANULADA' => 'Anulada'] as $estado => $nombre)
                    <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ $nombre }}</option>
                @endforeach
            </select></label>
            <label>Desde<input type="date" name="fecha_desde" value="{{ $filtros['fecha_desde'] ?? '' }}"></label>
            <label>Hasta<input type="date" name="fecha_hasta" value="{{ $filtros['fecha_hasta'] ?? '' }}"></label>
            <button>Filtrar</button>
        </form>
        @forelse($lista as $entrega)
            @php($produccion = \Brick\Math\BigDecimal::of((string) ($entrega->produccion_total ?? 0))->toScale(6))
            @php($aplicados = \Brick\Math\BigDecimal::of((string) ($entrega->litros_aplicados_total ?? 0))->toScale(6))
            @php($disponible = $produccion->minus($aplicados)->toScale(6))
            <p><a href="{{ route('leche.show', $entrega) }}">Entrega #{{ $entrega->id }}</a>
                · {{ $entrega->fecha }} · Turno {{ $entrega->turno }}
                · {{ $entrega->lote?->nombre }}
                · {{ ucfirst(strtolower($entrega->estado)) }}
                · Producción: {{ $produccion }} L · Disponibles: {{ $disponible }} L</p>
        @empty
            <p>No hay entregas de leche para mostrar.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
