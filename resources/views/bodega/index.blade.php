@extends('base')
@section('titulo', 'Bodega e insumos')
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>Bodega e insumos</h1>
    <nav class="acciones">
        @can('administrar', App\Models\Insumo::class)
            <a class="boton" href="{{ route('insumos.nuevo') }}">Nuevo insumo</a>
        @endcan
        <a href="{{ route('bodega.catalogos') }}">Categorías y unidades</a>
    </nav>
    <section>
        <form class="rejilla" action="{{ route('insumos.index') }}">
            <label>Buscar<input type="search" name="buscar" placeholder="Código o nombre" maxlength="120" value="{{ $filtros['buscar'] ?? '' }}"></label>
            <label>Categoría<select name="categoria_insumo_id">
                <option value="">Todas</option>
                @foreach($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected(($filtros['categoria_insumo_id'] ?? '') == $categoria->id)>{{ $categoria->nombre }}</option>
                @endforeach
            </select></label>
            <label>Estado<select name="estado">
                <option value="">Todos</option>
                <option value="1" @selected(($filtros['estado'] ?? '') === '1')>Activo</option>
                <option value="0" @selected(($filtros['estado'] ?? '') === '0')>Inactivo</option>
            </select></label>
            <label><input type="checkbox" name="bajo_minimo" value="1" @checked($filtros['bajo_minimo'] ?? false)> Solo bajo mínimo</label>
            <button>Filtrar</button>
        </form>
        @forelse($lista as $insumo)
            <p><a href="{{ route('insumos.show', $insumo) }}">{{ $insumo->codigo }} · {{ $insumo->nombre }}</a>
                · {{ $insumo->stock_actual }} {{ $insumo->unidad->codigo }} · {{ $insumo->estado ? 'Activo' : 'Inactivo' }}</p>
        @empty
            <p>No hay insumos para mostrar.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
