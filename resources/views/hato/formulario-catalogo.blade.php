@php
    $clave = $tipo->value.'-'.($item?->id ?? 'nuevo');
    $valor = fn ($campo, $default = null) => old('formulario') === $clave
        ? old($campo) : ($item?->getAttribute($campo) ?? $default);
@endphp
<form method="post" class="rejilla" action="{{ $item ? route('hato.catalogos.actualizar', [$tipo, $item->id]) : route('hato.crear', $tipo) }}">
    @csrf
    @if($item) @method('PATCH') @endif
    <input type="hidden" name="formulario" value="{{ $clave }}">
    <label>Nombre<input name="nombre" required maxlength="80" value="{{ $valor('nombre') }}"></label>
    @if($tipo === App\Enums\CatalogoHato::Categoria)
        <label>Sexo<select name="sexo_aplicable">
            @foreach(['AMBOS' => 'Ambos sexos', 'H' => 'Hembras', 'M' => 'Machos'] as $codigo => $nombre)
                <option value="{{ $codigo }}" @selected($valor('sexo_aplicable') === $codigo)>{{ $nombre }}</option>
            @endforeach
        </select></label>
        <label>Desde (meses)<input type="number" name="edad_minima_meses" min="0" max="65535" required value="{{ $valor('edad_minima_meses', 0) }}"></label>
        <label>Hasta antes de (meses)<input type="number" name="edad_maxima_meses" min="1" max="65535" placeholder="Sin límite" value="{{ $valor('edad_maxima_meses') }}"></label>
    @endif
    <button>{{ $item ? 'Guardar cambios' : 'Agregar' }}</button>
</form>
