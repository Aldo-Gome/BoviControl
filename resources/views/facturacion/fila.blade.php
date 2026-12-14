<fieldset class="rejilla">
    <legend>Línea</legend>
    <label>Producto<select data-campo="producto_id" name="detalles[{{ $i }}][producto_id]" required>
        <option value="">Selecciona</option>
        @foreach($productos as $producto)
            <option value="{{ $producto->id }}" @selected(($fila['producto_id'] ?? null) == $producto->id)>{{ $producto->codigo }} · {{ $producto->nombre }} ({{ $producto->tipo }} · {{ $producto->unidad->codigo }} · L {{ \Brick\Math\BigDecimal::of((string) $producto->precio)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }})</option>
        @endforeach
    </select></label>
    @if($flujoAnterior)
    <label>Entrega de leche (solo leche)<select data-campo="entrega_leche_id" name="detalles[{{ $i }}][entrega_leche_id]">
        <option value="">No aplica</option>
        @foreach($entregas as $entrega)
            <option value="{{ $entrega->id }}" @selected(($fila['entrega_leche_id'] ?? null) == $entrega->id)>#{{ $entrega->id }} · {{ $entrega->fecha }} {{ $entrega->turno }} ({{ $entrega->loteGanado?->nombre ?? $entrega->lote?->nombre }})</option>
        @endforeach
    </select></label>
    @endif
    <label>Animal (solo ganado)<select data-campo="animal_id" name="detalles[{{ $i }}][animal_id]">
        <option value="">No aplica</option>
        @foreach($animales as $animal)
            <option value="{{ $animal->id }}" @selected(($fila['animal_id'] ?? null) == $animal->id)>{{ $animal->arete }} {{ $animal->alias }}</option>
        @endforeach
    </select></label>
    <label>Descripción<input data-campo="descripcion" name="detalles[{{ $i }}][descripcion]" maxlength="200" value="{{ $fila['descripcion'] ?? '' }}" placeholder="Opcional (toma producto)"></label>
    <label>Cantidad<input data-campo="cantidad" name="detalles[{{ $i }}][cantidad]" inputmode="decimal" value="{{ $fila['cantidad'] ?? '' }}" required></label>
    <label>Precio unitario<input data-campo="precio_unitario" name="detalles[{{ $i }}][precio_unitario]" inputmode="decimal" value="{{ $fila['precio_unitario'] ?? '' }}" placeholder="Opcional"></label>
    <label>Descuento<input data-campo="descuento" name="detalles[{{ $i }}][descuento]" inputmode="decimal" value="{{ $fila['descuento'] ?? '0.00' }}"></label>
    <label>Tasa impuesto (0–1)<input data-campo="tasa_impuesto" name="detalles[{{ $i }}][tasa_impuesto]" inputmode="decimal" value="{{ $fila['tasa_impuesto'] ?? '0.000000' }}"></label>
    <button data-quitar type="button">Quitar línea</button>
</fieldset>
