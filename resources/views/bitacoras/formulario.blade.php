@extends('base')
@section('titulo', $bitacora ? 'Editar bitácora' : 'Nueva bitácora')
@section('contenido')
    <a href="{{ $bitacora ? route('bitacoras.show', [$tipo, $bitacora->id]) : route('bitacoras.index', $tipo) }}">← {{ $tipo->titulo() }}</a>
    <h1>{{ $bitacora ? 'Editar borrador' : 'Nueva bitácora' }} de {{ strtolower($tipo->titulo()) }}</h1>
    <section>
        @if($referencias->isEmpty())
            <p>Se necesita {{ $campo === 'lote_id' ? 'un lote activo' : 'un tipo de evento sanitario activo' }}.</p>
            <a href="{{ $campo === 'lote_id' ? route('lotes.index') : route('eventos-sanitarios.index') }}">Consultar catálogo</a>
        @else
            <form id="bitacora" method="post" action="{{ $bitacora ? route('bitacoras.update', [$tipo, $bitacora->id]) : route('bitacoras.store', $tipo) }}">
                @csrf
                @if($bitacora) @method('PUT') @endif
                <input type="hidden" name="_form" value="1">
                <div class="rejilla">
                    <label>Fecha y hora de la finca<input required name="fecha" type="datetime-local" step="1" value="{{ old('fecha', $fecha) }}"></label>
                    <label>{{ $campo === 'lote_id' ? 'Lote' : 'Tipo de evento' }}<select required name="{{ $campo }}">
                        <option value="">Selecciona</option>
                        @foreach($referencias as $referencia)
                            <option value="{{ $referencia->id }}" @selected(old($campo, $bitacora?->$campo) == $referencia->id)>{{ $referencia->nombre }}</option>
                        @endforeach
                    </select></label>
                    <label>Observación<input name="observacion" maxlength="500" value="{{ old('observacion', $bitacora?->observacion) }}"></label>
                </div>
                <h2>Detalles por animal</h2>
                <div id="filas">
                    @foreach(old('_form') ? old('detalles', []) : ($detalles ?: [[]]) as $i => $fila)
                        @include('bitacoras.fila')
                    @endforeach
                </div>
                <template id="plantilla-detalle">
                    @include('bitacoras.fila', ['i' => 0, 'fila' => []])
                </template>
                <div class="acciones">
                    <button type="button" id="agregar-detalle">Agregar detalle</button>
                    <button>Guardar borrador</button>
                </div>
            </form>
            <script>
                const filas = document.querySelector('#filas');
                const plantilla = document.querySelector('#plantilla-detalle');
                document.querySelector('#agregar-detalle').addEventListener('click', () => {
                    if (filas.children.length < 100) filas.append(plantilla.content.cloneNode(true));
                });
                filas.addEventListener('click', event => {
                    if (event.target.matches('[data-quitar]')) event.target.closest('fieldset').remove();
                });
                document.querySelector('#bitacora').addEventListener('submit', () => {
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
