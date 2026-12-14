@extends('base')
@section('titulo', 'Ubicaciones del animal')
@section('contenido')
    <a href="{{ $animal->trashed() ? route('hato') : route('hato.show', $animal) }}">← Hato</a>
    <h1>Ubicaciones de {{ $animal->arete }}</h1>
    <section>
        <p>Ubicación actual: {{ $origen?->lote->nombre ?? 'Sin lote' }}</p>
        @if($animal->estado === 'ACTIVO' && $destinos->isNotEmpty())
            <form method="post" class="rejilla" action="{{ route('ubicaciones.store', $animal) }}">
                @csrf
                @if($origen)<input type="hidden" name="origen_id" value="{{ $origen->lote_id }}">@endif
                <label>Destino<select name="lote_id" required>
                    <option value="">Selecciona</option>
                    @foreach($destinos as $destino)
                        <option value="{{ $destino->id }}" @selected(old('lote_id') == $destino->id)>{{ $destino->nombre }}</option>
                    @endforeach
                </select></label>
                @if($origen)
                    <label>Motivo<input name="motivo" required maxlength="255" value="{{ old('motivo') }}"></label>
                @endif
                <button>{{ $origen ? 'Trasladar' : 'Registrar ingreso' }}</button>
            </form>
        @elseif($animal->estado === 'ACTIVO')
            <p>No hay otro lote activo disponible.</p>
        @endif
    </section>
    <section>
        <h2>Historial en UTC</h2>
        @forelse($lista as $intervalo)
            <p><strong>{{ $intervalo->lote->nombre }}</strong> · {{ $intervalo->fecha_ingreso }} → {{ $intervalo->fecha_salida ?? 'Actual' }}
                @if($intervalo->motivo_salida) · {{ $intervalo->motivo_salida }} @endif</p>
        @empty
            <p>Sin ubicaciones registradas.</p>
        @endforelse
        @include('hato.paginas')
    </section>
@endsection
