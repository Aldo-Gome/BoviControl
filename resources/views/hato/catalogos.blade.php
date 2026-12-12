@extends('base')
@section('titulo', 'Catálogos del hato')
@section('contenido')
    <a href="{{ route('hato') }}">← Hato y animales</a>
    <h1>Catálogos del hato</h1>
    <p>Desactivar una opción la retira de los nuevos registros y conserva las fichas existentes.</p>
    @foreach(App\Enums\CatalogoHato::cases() as $tipo)
        <section>
            <h2>{{ $tipo->titulo() }}</h2>
            <form method="post" class="rejilla" action="{{ route('hato.crear', $tipo) }}">
                @csrf
                <input type="hidden" name="catalogo" value="{{ $tipo->value }}">
                <label>Nombre<input name="nombre" required maxlength="80" value="{{ old('catalogo') === $tipo->value ? old('nombre') : '' }}"></label>
                @if($tipo === App\Enums\CatalogoHato::Categoria)
                    <label>Sexo<select name="sexo_aplicable">
                        @foreach(['AMBOS' => 'Ambos sexos', 'H' => 'Hembras', 'M' => 'Machos'] as $codigo => $nombre)
                            <option value="{{ $codigo }}" @selected(old('sexo_aplicable') === $codigo)>{{ $nombre }}</option>
                        @endforeach
                    </select></label>
                    <label>Desde (meses)<input type="number" name="edad_minima_meses" min="0" max="65535" required value="{{ old('edad_minima_meses', 0) }}"></label>
                    <label>Hasta antes de (meses)<input type="number" name="edad_maxima_meses" min="1" max="65535" placeholder="Sin límite" value="{{ old('edad_maxima_meses') }}"></label>
                @endif
                <button>Agregar</button>
            </form>
            @foreach($opciones[$tipo->value] as $opcion)
                <form method="post" class="acciones" action="{{ route('hato.estado', [$tipo, $opcion->id]) }}">
                    @csrf
                    @method('PATCH')
                    <strong>@include('hato.opcion')</strong>
                    <span>{{ $opcion->estado ? 'Activo' : 'Inactivo' }}</span>
                    <button name="estado" value="{{ $opcion->estado ? 0 : 1 }}">{{ $opcion->estado ? 'Desactivar' : 'Activar' }}</button>
                </form>
            @endforeach
        </section>
    @endforeach
    <a class="boton" href="{{ route('hato.nuevo') }}">Registrar animal</a>
@endsection
