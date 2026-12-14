@extends('base')
@section('titulo', 'Lote de ganado')
@section('contenido')
    <a href="{{ route('lotes-ganado.index') }}">← Lotes de ganado</a>
    <h1>@can('administrar', App\Models\Lote::class){{ $grupo ? 'Editar lote ' : '' }}@endcan{{ $grupo?->nombre ?? 'Nuevo lote de ganado' }}</h1>
    <section>
        @can('administrar', App\Models\Lote::class)
            <form method="post" action="{{ $grupo ? route('lotes-ganado.update', $grupo) : route('lotes-ganado.store') }}">
                @csrf
                @if($grupo) @method('PUT') @endif
                <input type="hidden" name="_form" value="1">
                <div class="rejilla">
                    <label>Nombre<input name="nombre" maxlength="80" required value="{{ old('nombre', $grupo?->nombre) }}"></label>
                    <label>Estado<select name="estado">
                        <option value="1" @selected(old('estado', $grupo?->estado ?? true))>Activo</option>
                        <option value="0" @selected(!old('estado', $grupo?->estado ?? true))>Inactivo</option>
                    </select></label>
                </div>
                <h2>Animales activos</h2>
                <div class="rejilla">
                    @php($seleccion = old('_form') ? old('animales', []) : $miembros->pluck('id')->all())
                    @forelse($animales as $animal)
                        <label><input type="checkbox" name="animales[]" value="{{ $animal->id }}" @checked(in_array($animal->id, $seleccion))>
                            {{ $animal->arete }} {{ $animal->alias }}</label>
                    @empty
                        <p>No hay animales activos.</p>
                    @endforelse
                </div>
                <button>{{ $grupo ? 'Guardar cambios' : 'Guardar lote de ganado' }}</button>
            </form>
        @else
            <h2>Animales del lote</h2>
            @forelse($miembros as $animal)
                <p>{{ $animal->arete }} {{ $animal->alias }} · {{ $animal->estado }}</p>
            @empty
                <p>No hay animales asignados.</p>
            @endforelse
        @endcan
    </section>
@endsection
