@extends('base')
@section('titulo', 'Catálogos del hato')
@section('contenido')
    <a href="{{ route('hato') }}">← Hato y animales</a>
    <h1>Catálogos del hato</h1>
    <p>Desactivar una opción la retira de los nuevos registros y conserva las fichas existentes.</p>
    <form class="acciones" method="get" action="{{ route('hato.catalogos') }}">
        <input type="search" name="buscar" aria-label="Nombre del catálogo" placeholder="Buscar por nombre" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}">
        <label>Estado<select name="estado">
            <option value="">Todos</option>
            <option value="1" @selected(($filtros['estado'] ?? '') === '1')>Activo</option>
            <option value="0" @selected(($filtros['estado'] ?? '') === '0')>Inactivo</option>
        </select></label>
        <button>Filtrar</button>
        <a href="{{ route('hato.catalogos') }}">Limpiar</a>
    </form>
    @foreach(App\Enums\CatalogoHato::cases() as $tipo)
        <section>
            <h2>{{ $tipo->titulo() }}</h2>
            @include('hato.formulario-catalogo', ['item' => null])
            @foreach($opciones[$tipo->value] as $opcion)
                <form method="post" class="acciones" action="{{ route('hato.catalogos.actualizar', [$tipo, $opcion->id]) }}">
                    @csrf
                    @method('PATCH')
                    <strong>@include('hato.opcion')</strong>
                    <span>{{ $opcion->estado ? 'Activo' : 'Inactivo' }}</span>
                    <button name="estado" value="{{ $opcion->estado ? 0 : 1 }}">{{ $opcion->estado ? 'Desactivar' : 'Activar' }}</button>
                </form>
                <details @if(old('formulario') === $tipo->value.'-'.$opcion->id) open @endif>
                    <summary>Editar {{ $opcion->nombre }}</summary>
                    @include('hato.formulario-catalogo', ['item' => $opcion])
                </details>
            @endforeach
            @include('hato.paginas', ['lista' => $opciones[$tipo->value]])
        </section>
    @endforeach
    <a class="boton" href="{{ route('hato.nuevo') }}">Registrar animal</a>
@endsection
