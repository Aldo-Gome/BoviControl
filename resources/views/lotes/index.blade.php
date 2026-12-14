@extends('base')
@section('titulo', 'Potreros y lotes')
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>Potreros y lotes</h1>
    @can('administrar', App\Models\Lote::class)
        <section>
            <details @if($errors->any()) open @endif>
                <summary>Nuevo lote</summary>
                @include('lotes.formulario', ['lote' => null])
            </details>
        </section>
    @endcan
    <section>
        <form class="rejilla" action="{{ route('lotes.index') }}">
            <label>Buscar<input name="buscar" type="search" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}"></label>
            <label>Tipo<select name="tipo">
                <option value="">Todos</option>
                @foreach(['POTRERO' => 'Potrero', 'CORRAL' => 'Corral'] as $codigo => $nombre)
                    <option value="{{ $codigo }}" @selected(($filtros['tipo'] ?? '') === $codigo)>{{ $nombre }}</option>
                @endforeach
            </select></label>
            <label>Estado<select name="estado">
                <option value="">Todos</option>
                <option value="1" @selected(($filtros['estado'] ?? '') === '1')>Activo</option>
                <option value="0" @selected(($filtros['estado'] ?? '') === '0')>Inactivo</option>
            </select></label>
            <button>Filtrar</button>
        </form>
        @forelse($lista as $lote)
            <p><a href="{{ route('lotes.show', $lote) }}">{{ $lote->nombre }}</a>
                · {{ ucfirst(strtolower($lote->tipo)) }} · {{ $lote->ocupacion }}/{{ $lote->capacidad }} · {{ $lote->estado ? 'Activo' : 'Inactivo' }}</p>
        @empty
            <p>No hay lotes para mostrar.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
