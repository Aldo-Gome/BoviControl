@extends('base')
@section('titulo', 'Catálogos de bodega')
@section('contenido')
    <a href="{{ route('insumos.index') }}">← Bodega</a>
    <h1>Categorías y unidades</h1>
    <section>
        <h2>Categorías de insumos</h2>
        @can('administrar', App\Models\Insumo::class)
            <form class="acciones" method="post" action="{{ route('bodega.crearCategoria') }}">
                @csrf
                <label>Nombre de la nueva categoría<input name="nombre" maxlength="80" required></label>
                <button>Agregar categoría</button>
            </form>
        @endcan
        @forelse($lista as $categoria)
            @can('administrar', App\Models\Insumo::class)
                <form class="acciones" method="post" action="{{ route('bodega.editarCategoria', $categoria) }}">
                    @csrf
                    @method('PATCH')
                    <label>Nombre<input name="nombre" maxlength="80" required value="{{ $categoria->nombre }}"></label>
                    <label>Estado<select name="estado">
                        <option value="1" @selected($categoria->estado)>Activa</option>
                        <option value="0" @selected(!$categoria->estado)>Inactiva</option>
                    </select></label>
                    <button>Actualizar categoría</button>
                </form>
            @else
                <p>{{ $categoria->nombre }} · {{ $categoria->estado ? 'Activa' : 'Inactiva' }}</p>
            @endcan
        @empty
            <p>No hay categorías registradas.</p>
        @endforelse
        @include('hato.paginas')
    </section>
    <section>
        <h2>Unidades de medida</h2>
        @foreach($unidades as $unidad)
            <p>{{ $unidad->codigo }} · {{ $unidad->nombre }} · {{ ucfirst(strtolower($unidad->dimension)) }}</p>
        @endforeach
    </section>
@endsection
