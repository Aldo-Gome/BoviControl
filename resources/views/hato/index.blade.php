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
        <form class="acciones" action="{{ route('hato') }}">
            <input type="search" name="buscar" aria-label="Arete o alias" placeholder="Arete o alias" maxlength="80" value="{{ $busqueda }}">
            <button>Buscar</button>
            @if($busqueda !== '')<a href="{{ route('hato') }}">Limpiar</a>@endif
        </form>
        @forelse($animales as $animal)
            <details class="animal">
                <summary>{{ $animal->arete }} {{ $animal->alias }} <span>· {{ $animal->categoria }} · {{ $animal->raza }} · {{ $animal->estado }}</span></summary>
                <dl class="ficha">
                    <div><dt>Sexo</dt><dd>{{ $animal->sexo === 'H' ? 'Hembra' : 'Macho' }}</dd></div>
                    <div><dt>Propósito</dt><dd>{{ $animal->proposito }}</dd></div>
                    <div><dt>Nacimiento</dt><dd>{{ $animal->fecha_nacimiento ?? 'Sin fecha' }}</dd></div>
                    <div><dt>Peso inicial</dt><dd>{{ $animal->peso_inicial_kg ? rtrim(rtrim($animal->peso_inicial_kg, '0'), '.').' kg' : 'Sin peso' }}</dd></div>
                    <div><dt>Madre</dt><dd>{{ $animal->madre ?? 'Desconocida' }}</dd></div>
                    <div><dt>Padre</dt><dd>{{ $animal->padre ?? 'Desconocido' }}</dd></div>
                </dl>
            </details>
        @empty
            <p>{{ $busqueda === '' ? 'Aún no hay animales registrados.' : 'No hay coincidencias para esta búsqueda.' }}</p>
        @endforelse
        <nav class="acciones">
            @if($animales->previousPageUrl())<a href="{{ $animales->previousPageUrl() }}">← Anterior</a>@endif
            @if($animales->nextPageUrl())<a href="{{ $animales->nextPageUrl() }}">Siguiente →</a>@endif
        </nav>
    </section>
@endsection
