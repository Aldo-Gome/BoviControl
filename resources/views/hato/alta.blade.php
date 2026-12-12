@extends('base')
@section('titulo', 'Registrar animal')
@section('contenido')
    <a href="{{ route('hato') }}">← Hato y animales</a>
    <h1>Registrar animal</h1>
    <section>
        @if(collect($opciones)->contains(fn ($lista) => $lista->isEmpty()))
            <h2>Faltan opciones para registrar animales</h2>
            <p>Se necesita al menos una raza, una categoría y un propósito productivo activos.</p>
            @can('catalogos', App\Models\Animal::class)
                <a class="boton" href="{{ route('hato.catalogos') }}">Gestionar catálogos</a>
            @else
                <p>Solicita al administrador que complete los catálogos.</p>
            @endcan
        @else
            <p>El arete es permanente. La categoría se valida con la edad de hoy, {{ $hoy }}, si se conoce el nacimiento.</p>
            <form method="post" action="{{ route('hato.registrar') }}">
                @csrf
                <div class="rejilla">
                    <label>Arete<input name="arete" maxlength="40" required value="{{ old('arete') }}"></label>
                    <label>Sexo<select name="sexo" required>
                        <option value="">Selecciona</option>
                        <option value="H" @selected(old('sexo') === 'H')>Hembra</option>
                        <option value="M" @selected(old('sexo') === 'M')>Macho</option>
                    </select></label>
                    @foreach(App\Enums\CatalogoHato::cases() as $tipo)
                        <label>{{ $tipo->titulo() }}
                            <select name="{{ $tipo->campo() }}" required>
                                <option value="">Selecciona</option>
                                @foreach($opciones[$tipo->value] as $opcion)
                                    <option value="{{ $opcion->id }}" @selected(old($tipo->campo()) == $opcion->id)>@include('hato.opcion')</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
                <h2 class="acciones">Datos opcionales</h2>
                <div class="rejilla">
                    <label>Alias<input name="alias" maxlength="80" value="{{ old('alias') }}"></label>
                    <label>Nacimiento<input type="date" name="fecha_nacimiento" max="{{ $hoy }}" value="{{ old('fecha_nacimiento') }}"></label>
                    <label>Peso inicial (kg)<input type="number" name="peso_inicial_kg" step="0.000001" min="0.000001" value="{{ old('peso_inicial_kg') }}"></label>
                    @foreach(['H' => 'madre', 'M' => 'padre'] as $sexo => $nombre)
                        <label>{{ ucfirst($nombre) }}
                            <select name="{{ $nombre }}_id">
                                <option value="">Sin registrar</option>
                                @foreach($padres->get($sexo, []) as $animal)
                                    <option value="{{ $animal->id }}" @selected(old($nombre.'_id') == $animal->id)>{{ $animal->arete }} {{ $animal->alias }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
                <div class="acciones"><a href="{{ route('hato') }}">Cancelar</a><button>Registrar animal</button></div>
            </form>
        @endif
    </section>
@endsection
