@php($esAlimentacion = $tipo === App\Enums\TipoBitacora::Alimentacion)
<fieldset class="rejilla">
    <legend>Detalle</legend>
    <label>Animal<select data-campo="animal_id" name="detalles[{{ $i }}][animal_id]" required>
        <option value="">Selecciona</option>
        @foreach($animales as $animal)
            <option value="{{ $animal->id }}" @selected(($fila['animal_id'] ?? null) == $animal->id)>{{ $animal->arete }} {{ $animal->alias }}</option>
        @endforeach
    </select></label>
    <label>Insumo<select data-campo="insumo_id" name="detalles[{{ $i }}][insumo_id]" @required($esAlimentacion)>
        <option value="">{{ $esAlimentacion ? 'Selecciona' : 'Sin consumo de insumo' }}</option>
        @foreach($insumos as $insumo)
            <option value="{{ $insumo->id }}" @selected(($fila['insumo_id'] ?? null) == $insumo->id)>{{ $insumo->nombre }} ({{ $insumo->unidad->codigo }})</option>
        @endforeach
    </select></label>
    <label>{{ $esAlimentacion ? 'Cantidad' : 'Dosis registrada' }}<input data-campo="cantidad" name="detalles[{{ $i }}][cantidad]" inputmode="decimal" value="{{ $fila['cantidad'] ?? '' }}" @required($esAlimentacion)></label>
    <label>Unidad<select data-campo="unidad_medida_id" name="detalles[{{ $i }}][unidad_medida_id]" @required($esAlimentacion)>
        <option value="">Selecciona si hubo consumo</option>
        @foreach($unidades as $unidad)
            <option value="{{ $unidad->id }}" @selected(($fila['unidad_medida_id'] ?? null) == $unidad->id)>{{ $unidad->codigo }}</option>
        @endforeach
    </select></label>
    @unless($esAlimentacion)
        <label>Próxima aplicación<input type="date" data-campo="proxima_aplicacion" name="detalles[{{ $i }}][proxima_aplicacion]" value="{{ $fila['proxima_aplicacion'] ?? '' }}"></label>
        <label>Observación del detalle<input maxlength="500" data-campo="observacion" name="detalles[{{ $i }}][observacion]" value="{{ $fila['observacion'] ?? '' }}"></label>
    @endunless
    <button data-quitar type="button">Quitar detalle</button>
</fieldset>
