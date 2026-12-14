@extends('base')
@section('titulo', $entrega ? 'Editar entrega de leche' : 'Nueva entrega de leche')
@section('contenido')
    <a href="{{ $entrega ? route('leche.show', $entrega) : route('leche.index') }}">← Producción lechera</a>
    <h1>{{ $entrega ? 'Editar borrador #' . $entrega->id : 'Nueva entrega de leche' }}</h1>
    <section>
        @if($lotes->isEmpty())
            <p>Se necesita un lote activo para registrar entregas.</p>
            <a href="{{ route('lotes.index') }}">Consultar lotes</a>
        @else
            <p>Hora de corte de finca ({{ config('bovicontrol.zona') }}): AM {{ $cortes['AM'] }} · PM {{ $cortes['PM'] }}.</p>
            <form id="entrega-leche" method="post" action="{{ $entrega ? route('leche.update', $entrega) : route('leche.store') }}">
                @csrf
                @if($entrega) @method('PUT') @endif
                <input type="hidden" name="_form" value="1">
                <div class="rejilla">
                    <label>Fecha operativa (finca)<input required name="fecha" type="date" value="{{ old('fecha', $fecha) }}"></label>
                    <label>Lote<select required name="lote_id">
                        <option value="">Selecciona</option>
                        @foreach($lotes as $lote)
                            <option value="{{ $lote->id }}" @selected(old('lote_id', $entrega?->lote_id) == $lote->id)>{{ $lote->nombre }}</option>
                        @endforeach
                    </select></label>
                    <label>Turno<select required name="turno">
                        <option value="">Selecciona</option>
                        @foreach(['AM', 'PM'] as $turno)
                            <option value="{{ $turno }}" @selected(old('turno', $entrega?->turno) === $turno)>{{ $turno }}</option>
                        @endforeach
                    </select></label>
                </div>
                <h2>Detalles por vaca</h2>
                <div id="filas">
                    @foreach(old('_form') ? old('detalles', []) : ($detalles ?: [[]]) as $i => $fila)
                        @include('leche.fila')
                    @endforeach
                </div>
                <template id="plantilla-detalle">
                    @include('leche.fila', ['i' => 0, 'fila' => []])
                </template>
                <div class="acciones">
                    <button type="button" id="agregar-detalle">Agregar vaca</button>
                    <button>Guardar borrador</button>
                </div>
            </form>
            <script>
                const filas = document.querySelector('#filas');
                const plantilla = document.querySelector('#plantilla-detalle');
                document.querySelector('#agregar-detalle').addEventListener('click', () => {
                    if (filas.children.length < 200) filas.append(plantilla.content.cloneNode(true));
                });
                filas.addEventListener('click', event => {
                    if (event.target.matches('[data-quitar]')) event.target.closest('fieldset').remove();
                });
                document.querySelector('#entrega-leche').addEventListener('submit', () => {
                    Array.from(filas.children).forEach((fila, indice) => {
                        fila.querySelectorAll('[data-campo]').forEach(campo => {
                            campo.name = 'detalles[' + indice + '][' + campo.dataset.campo + ']';
                        });
                    });
                });
            </script>
        @endif
    </section>
@endsection
