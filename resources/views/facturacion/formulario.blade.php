@extends('base')
@section('titulo', $factura ? 'Editar borrador de factura' : 'Nuevo borrador de factura')
@section('contenido')
    <a href="{{ $factura ? route('facturacion.show', $factura) : route('facturacion.index') }}">← Facturación</a>
    <h1>{{ $factura ? 'Editar borrador #' . $factura->id : 'Nuevo borrador de factura' }}</h1>
    <section>
        @if($series->isEmpty() || $clientes->isEmpty() || $productos->isEmpty())
            <p>Se requiere al menos una serie, un cliente y un producto activos.</p>
        @else
            <form id="factura-form" method="post" action="{{ $factura ? route('facturacion.update', $factura) : route('facturacion.store') }}">
                @csrf
                @if($factura) @method('PUT') @endif
                <input type="hidden" name="_form" value="1">
                <div class="rejilla">
                    <label>Serie<select required name="serie_facturacion_id">
                        <option value="">Selecciona</option>
                        @foreach($series as $serie)
                            <option value="{{ $serie->id }}" @selected(old('serie_facturacion_id', $factura?->serie_facturacion_id) == $serie->id)>{{ $serie->prefijo }}</option>
                        @endforeach
                    </select></label>
                    <label>Cliente<select required name="cliente_id">
                        <option value="">Selecciona</option>
                        @foreach($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected(old('cliente_id', $factura?->cliente_id) == $cliente->id)>{{ $cliente->nombre }}</option>
                        @endforeach
                    </select></label>
                </div>
                <h2>Líneas de factura</h2>
                <div id="filas">
                    @foreach(old('_form') ? old('detalles', []) : ($detalles ?: [[]]) as $i => $fila)
                        @include('facturacion.fila')
                    @endforeach
                </div>
                <template id="plantilla-linea">
                    @include('facturacion.fila', ['i' => 0, 'fila' => []])
                </template>
                <div class="acciones">
                    <button type="button" id="agregar-linea">Agregar línea</button>
                    <button>Guardar borrador</button>
                </div>
            </form>
            <script>
                const filas = document.querySelector('#filas');
                const plantilla = document.querySelector('#plantilla-linea');
                document.querySelector('#agregar-linea').addEventListener('click', () => {
                    if (filas.children.length < 200) filas.append(plantilla.content.cloneNode(true));
                });
                filas.addEventListener('click', event => {
                    if (event.target.matches('[data-quitar]')) event.target.closest('fieldset').remove();
                });
                document.querySelector('#factura-form').addEventListener('submit', () => {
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
