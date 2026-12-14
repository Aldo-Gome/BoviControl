@extends('base')
@section('titulo', 'Tipos de evento sanitario')
@section('contenido')
    <a href="{{ route('bitacoras.index', App\Enums\TipoBitacora::Sanidad) }}">← Sanidad</a>
    <h1>Tipos de evento sanitario</h1>
    <section>
        @can('administrar', App\Models\Bitacora::class)
            <form class="acciones" method="post" action="{{ route('eventos-sanitarios.store') }}">
                @csrf
                <label>Nuevo tipo de evento<input name="nombre" maxlength="80" required></label>
                <button>Registrar tipo</button>
            </form>
        @endcan
        @forelse($lista as $evento)
            @can('administrar', App\Models\Bitacora::class)
                <form class="acciones" method="post" action="{{ route('eventos-sanitarios.update', $evento) }}">
                    @csrf
                    @method('PATCH')
                    <label>Nombre<input name="nombre" maxlength="80" required value="{{ $evento->nombre }}"></label>
                    <label>Estado<select name="estado">
                        <option value="1" @selected($evento->estado)>Activo</option>
                        <option value="0" @selected(!$evento->estado)>Inactivo</option>
                    </select></label>
                    <button>Actualizar tipo</button>
                </form>
            @else
                <p>{{ $evento->nombre }} · {{ $evento->estado ? 'Activo' : 'Inactivo' }}</p>
            @endcan
        @empty
            <p>No hay tipos de evento registrados.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
