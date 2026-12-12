{{ $opcion->nombre }}
@if(isset($opcion->sexo_aplicable))
    · {{ ['H' => 'Hembras', 'M' => 'Machos', 'AMBOS' => 'Ambos sexos'][$opcion->sexo_aplicable] }}
    · Desde {{ $opcion->edad_minima_meses }} meses
    @if($opcion->edad_maxima_meses !== null)
        hasta antes de {{ $opcion->edad_maxima_meses }} meses
    @endif
@endif
