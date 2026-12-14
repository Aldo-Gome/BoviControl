<dl class="ficha">
    <div><dt>Sexo</dt><dd>{{ $animal->sexo === 'H' ? 'Hembra' : 'Macho' }}</dd></div>
    <div><dt>Propósito</dt><dd>{{ $animal->proposito->nombre }}</dd></div>
    <div><dt>Nacimiento</dt><dd>{{ $animal->fecha_nacimiento ?? 'Sin fecha' }}</dd></div>
    <div><dt>Peso inicial</dt><dd>{{ $animal->peso_inicial_kg ? \Brick\Math\BigDecimal::of((string) $animal->peso_inicial_kg)->toScale(2, \Brick\Math\RoundingMode::HalfUp).' kg' : 'Sin peso' }}</dd></div>
    <div><dt>Madre</dt><dd>{{ $animal->madre?->arete ?? 'Desconocida' }}</dd></div>
    <div><dt>Padre</dt><dd>{{ $animal->padre?->arete ?? 'Desconocido' }}</dd></div>
</dl>
