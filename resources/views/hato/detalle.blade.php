@extends('base')
@section('titulo', 'Ficha de animal')
@section('contenido')
    <a href="{{ route('hato') }}">← Hato y animales</a>
    <h1>{{ $animal->arete }} {{ $animal->alias }}</h1>
    <section>
        <small>{{ $animal->estado }}</small>
        <h2>{{ $animal->categoria->nombre }} · {{ $animal->raza->nombre }}</h2>
        @include('hato.ficha')
        <a class="boton" href="{{ route('ubicaciones.index', $animal) }}">Historial de ubicaciones</a>
        @if($animal->estado === 'ACTIVO')
            @can('corregir', App\Models\Animal::class)
                <a class="boton" href="{{ route('hato.editar', $animal) }}">Editar ficha</a>
            @endcan
        @endif
    </section>
    @if($animal->estado === 'ACTIVO')
        @can('baja', App\Models\Animal::class)
            <section>
                <details @if($errors->any()) open @endif>
                    <summary>Dar de baja</summary>
                    <p>La baja cerrará la ubicación abierta y retirará el animal del listado. El arete seguirá reservado. Las ventas se registran en facturación.</p>
                    <form method="post" class="rejilla" action="{{ route('hato.baja', $animal) }}">
                        @csrf
                        @method('DELETE')
                        <label>Motivo<input name="motivo" required maxlength="255" value="{{ old('motivo') }}"></label>
                        <button>Confirmar baja de {{ $animal->arete }}</button>
                    </form>
                </details>
            </section>
        @endcan
    @endif
@endsection
