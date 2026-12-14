@extends('base')
@section('titulo', 'Hato y animales')
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>Hato y animales</h1>
    <nav class="acciones">
        <a class="boton" href="{{ route('hato.nuevo') }}">Registrar animal</a>
        @can('catalogos', App\Models\Animal::class)
            <a href="{{ route('hato.catalogos') }}">Gestionar catálogos</a>
        @endcan
    </nav>
    <section>
        <form class="rejilla" action="{{ route('hato') }}">
            <label>Buscar<input type="search" name="buscar" placeholder="Arete o alias" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}"></label>
            <label>Sexo<select name="sexo">
                <option value="">Ambos</option>
                <option value="H" @selected(($filtros['sexo'] ?? '') === 'H')>Hembra</option>
                <option value="M" @selected(($filtros['sexo'] ?? '') === 'M')>Macho</option>
            </select></label>
            <label>Estado<select name="estado">
                <option value="">Todos</option>
                <option value="ACTIVO" @selected(($filtros['estado'] ?? '') === 'ACTIVO')>Activo</option>
                <option value="VENDIDO" @selected(($filtros['estado'] ?? '') === 'VENDIDO')>Vendido</option>
            </select></label>
            @foreach(App\Enums\CatalogoHato::cases() as $tipo)
                <label>{{ $tipo->titulo() }}<select name="{{ $tipo->campo() }}">
                    <option value="">Cualquiera</option>
                    @foreach($opciones[$tipo->value] as $opcion)
                        <option value="{{ $opcion->id }}" @selected(($filtros[$tipo->campo()] ?? '') == $opcion->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select></label>
            @endforeach
            <button>Buscar</button>
            <a href="{{ route('hato') }}">Limpiar filtros</a>
        </form>
        @forelse($animales as $animal)
            <details class="animal">
                <summary>{{ $animal->arete }} {{ $animal->alias }} <span>· {{ $animal->categoria->nombre }} · {{ $animal->raza->nombre }} · {{ $animal->estado }}</span></summary>
                @include('hato.ficha')
                <a href="{{ route('hato.show', $animal) }}">Ver ficha completa</a>
            </details>
        @empty
            <p>{{ ! array_filter($filtros) ? 'Aún no hay animales registrados.' : 'No hay coincidencias para esta búsqueda.' }}</p>
        @endforelse
        @include('hato.paginas', ['lista' => $animales])
    </section>
@endsection
