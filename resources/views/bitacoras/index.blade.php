@extends('base')
@section('titulo', $tipo->titulo())
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>{{ $tipo->titulo() }}</h1>
    <nav class="acciones">
        <a class="boton" href="{{ route('bitacoras.nueva', $tipo) }}">Nueva bitácora</a>
        @if($tipo === App\Enums\TipoBitacora::Sanidad)
            <a href="{{ route('eventos-sanitarios.index') }}">Tipos de evento sanitario</a>
        @endif
    </nav>
    <section>
        <form class="rejilla" action="{{ route('bitacoras.index', $tipo) }}">
            <label>Buscar en observación<input name="buscar" type="search" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}"></label>
            <label>Estado<select name="estado">
                <option value="">Todos</option>
                @foreach(['BORRADOR' => 'Borrador', 'CONFIRMADA' => 'Confirmada', 'ANULADA' => 'Anulada'] as $estado => $nombre)
                    <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ $nombre }}</option>
                @endforeach
            </select></label>
            <button>Filtrar</button>
        </form>
        @forelse($lista as $bitacora)
            <p><a href="{{ route('bitacoras.show', [$tipo, $bitacora->id]) }}">Bitácora #{{ $bitacora->id }}</a>
                · {{ \Carbon\CarbonImmutable::parse($bitacora->fecha, 'UTC')->setTimezone(App\Services\Bitacoras::ZONA)->format('d/m/Y H:i') }}
                · {{ ucfirst(strtolower($bitacora->estado)) }} @if($bitacora->observacion) · {{ $bitacora->observacion }} @endif</p>
        @empty
            <p>No hay bitácoras para mostrar.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
