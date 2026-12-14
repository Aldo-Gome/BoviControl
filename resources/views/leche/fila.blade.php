<fieldset class="rejilla">
    <legend>Vaca</legend>
    <label>Vaca<select data-campo="animal_id" name="detalles[{{ $i }}][animal_id]" required>
        <option value="">Selecciona</option>
        @foreach($vacas as $vaca)
            <option value="{{ $vaca->id }}" @selected(($fila['animal_id'] ?? null) == $vaca->id)>{{ $vaca->arete }} {{ $vaca->alias }}</option>
        @endforeach
    </select></label>
    <label>Litros producidos<input data-campo="litros_producidos" name="detalles[{{ $i }}][litros_producidos]" inputmode="decimal" value="{{ isset($fila['litros_producidos']) ? (string) \Brick\Math\BigDecimal::of((string) $fila['litros_producidos'])->toScale(2, \Brick\Math\RoundingMode::HalfUp) : '' }}" required></label>
    <button data-quitar type="button">Quitar detalle</button>
</fieldset>
