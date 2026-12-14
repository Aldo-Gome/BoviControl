@extends('base')
@section('titulo', 'Lotes de ganado')
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>Lotes de ganado</h1>
    <p>Clasifica animales para operaciones como el ordeño. La selección es independiente del potrero o corral.</p>
    @can('administrar', App\Models\Lote::class)
        <a class="boton" href="{{ route('lotes-ganado.nuevo') }}">Nuevo lote de ganado</a>
    @endcan
    <section>
        @forelse($lista as $grupo)
            <div class="acciones">
                <p><a href="{{ route('lotes-ganado.show', $grupo) }}">{{ $grupo->nombre }}</a>
                    · {{ $grupo->animales_count }} animales · {{ $grupo->estado ? 'Activo' : 'Inactivo' }}</p>
                @can('administrar', App\Models\Lote::class)
                    <a class="boton boton-sec" href="{{ route('lotes-ganado.show', $grupo) }}"
                        aria-label="Editar lote {{ $grupo->nombre }}">Editar</a>
                @endcan
            </div>
        @empty
            <p>No hay lotes de ganado registrados.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
