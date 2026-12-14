<form class="rejilla" method="post" action="{{ $lote ? route('lotes.update', $lote) : route('lotes.store') }}">
    @csrf
    @if($lote) @method('PATCH') @endif
    <label>Nombre<input required name="nombre" maxlength="80" value="{{ old('nombre', $lote?->nombre) }}"></label>
    <label>Ubicación<input name="ubicacion" maxlength="200" value="{{ old('ubicacion', $lote?->ubicacion) }}"></label>
    <label>Tipo<select name="tipo">
        @foreach(['POTRERO' => 'Potrero', 'CORRAL' => 'Corral'] as $codigo => $nombre)
            <option value="{{ $codigo }}" @selected(old('tipo', $lote?->tipo) === $codigo)>{{ $nombre }}</option>
        @endforeach
    </select></label>
    <label>Capacidad<input required type="number" name="capacidad" min="1" max="4294967295" value="{{ old('capacidad', $lote?->capacidad) }}"></label>
    @if($lote)
        <label>Estado<select name="estado">
            <option value="1" @selected(old('estado', (int) $lote->estado) == 1)>Activo</option>
            <option value="0" @selected(old('estado', (int) $lote->estado) == 0)>Inactivo</option>
        </select></label>
    @endif
    <button>{{ $lote ? 'Guardar cambios' : 'Registrar lote' }}</button>
</form>
