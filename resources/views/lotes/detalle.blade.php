@extends('base')
@section('titulo', 'Ficha de lote')
@section('contenido')
    <a href="{{ route('lotes.index') }}">← Potreros y corrales</a>
    <h1>{{ $lote->nombre }}</h1>
    <section>
        <p>{{ ucfirst(strtolower($lote->tipo)) }} · {{ $lote->estado ? 'Activo' : 'Inactivo' }}</p>
        @if($lote->ubicacion)<p>{{ $lote->ubicacion }}</p>@endif
        <h2>Ocupación {{ $lista->total() }}/{{ $lote->capacidad }}</h2>
        @forelse($lista as $intervalo)
            <p><a href="{{ route('ubicaciones.index', $intervalo->animal_id) }}">{{ $intervalo->animal->arete }} {{ $intervalo->animal->alias }}</a></p>
        @empty
            <p>Sin animales asignados.</p>
        @endforelse
        @include('hato.paginas')
    </section>
    @can('administrar', App\Models\Lote::class)
        <section>
            <h2>Editar lote</h2>
            @include('lotes.formulario')
            @if(!$lista->total())
                <form method="post" action="{{ route('lotes.destroy', $lote) }}">
                    @csrf
                    @method('DELETE')
                    <button>Dar de baja {{ $lote->nombre }}</button>
                </form>
            @endif
        </section>
    @endcan
@endsection
