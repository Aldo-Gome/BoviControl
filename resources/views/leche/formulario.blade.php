@extends('base')
@section('titulo', $entrega ? 'Editar registro de ordeño' : 'Nuevo registro de ordeño')
@section('contenido')
    <a href="{{ $entrega ? route('leche.show', $entrega) : route('leche.index') }}">← Producción lechera</a>
    <h1>{{ $entrega ? 'Editar borrador #' . $entrega->id : 'Nuevo registro de ordeño' }}</h1>
    <section>
        <p>Hora de corte de finca ({{ config('bovicontrol.zona') }}): AM {{ $cortes['AM'] }} · PM {{ $cortes['PM'] }}.</p>
        @php($esRegistroDeUbicacion = $entrega && $entrega->lote_id)
        @if($esRegistroDeUbicacion ? $lotes->isEmpty() : $grupos->isEmpty())
            <p>Se necesita un lote de ganado activo para registrar el ordeño.</p>
            <a href="{{ route('lotes-ganado.index') }}">Consultar lotes de ganado</a>
        @else
            <form id="entrega-leche" method="post" action="{{ $entrega ? route('leche.update', $entrega) : route('leche.store') }}">
                @csrf
                @if($entrega) @method('PUT') @endif
                <input type="hidden" name="_form" value="1">
                <div class="rejilla">
                    <label>Fecha operativa (finca)<input required name="fecha" type="date" value="{{ old('fecha', $fecha) }}"></label>
                    @if($esRegistroDeUbicacion)
                    <label>Ubicación de registro anterior<select required name="lote_id">
                        <option value="">Selecciona</option>
                        @foreach($lotes as $lote)
                            <option value="{{ $lote->id }}" @selected(old('lote_id', $entrega?->lote_id) == $lote->id)>{{ $lote->nombre }}</option>
                        @endforeach
                    </select></label>
                    @else
                    <label>Lote de ganado<select required name="lote_ganado_id">
                        <option value="">Selecciona</option>
                        @foreach($grupos as $grupo)
                            <option value="{{ $grupo->id }}" data-vacas="{{ route('leche.vacas', $grupo) }}" @selected(old('lote_ganado_id', $entrega?->lote_ganado_id) == $grupo->id)>{{ $grupo->nombre }}</option>
                        @endforeach
                    </select></label>
                    @endif
                    <label>Turno<select required name="turno">
                        <option value="">Selecciona</option>
                        @foreach(['AM', 'PM'] as $turno)
                            <option value="{{ $turno }}" @selected(old('turno', $entrega?->turno) === $turno)>{{ $turno }}</option>
                        @endforeach
                    </select></label>
                </div>
                <h2>Detalles por vaca</h2>
                <p id="estado-carga" role="status"></p>
                <div id="filas">
                    @foreach(old('_form') ? old('detalles', []) : ($detalles ?: ($esRegistroDeUbicacion ? [[]] : [])) as $i => $fila)
                        @include('leche.fila')
                    @endforeach
                </div>
                <template id="plantilla-detalle">
                    @include('leche.fila', ['i' => 0, 'fila' => []])
                </template>
                <div class="acciones">
                    @if($esRegistroDeUbicacion)
                        <button type="button" id="agregar-detalle">Agregar vaca</button>
                    @else
                        <button type="button" id="cargar-vacas">Cargar vacas del lote</button>
                    @endif
                    <button id="guardar-ordeño">Guardar borrador</button>
                </div>
            </form>
            <script>
                const filas = document.querySelector('#filas');
                const plantilla = document.querySelector('#plantilla-detalle');
                document.querySelector('#agregar-detalle')?.addEventListener('click', () => {
                    if (filas.children.length < 200) filas.append(plantilla.content.cloneNode(true));
                });
                const grupo = document.querySelector('[name="lote_ganado_id"]');
                const fecha = document.querySelector('[name="fecha"]');
                const estado = document.querySelector('#estado-carga');
                const guardar = document.querySelector('#guardar-ordeño');
                let ultimaCarga = 0;
                async function cargarVacas() {
                    const carga = ++ultimaCarga;
                    const url = grupo.selectedOptions[0]?.dataset.vacas;
                    if (!url || !fecha.value) {
                        guardar.disabled = false;
                        return;
                    }
                    const litros = new Map(Array.from(filas.children, fila => [
                        fila.querySelector('[data-campo="animal_id"]').value,
                        fila.querySelector('[data-campo="litros_producidos"]').value,
                    ]));
                    guardar.disabled = true;
                    estado.textContent = 'Cargando vacas…';
                    try {
                        const respuesta = await fetch(url + '?' + new URLSearchParams({fecha: fecha.value}), {
                            headers: {'Accept': 'application/json'},
                        });
                        if (!respuesta.ok) throw new Error();
                        const {data} = await respuesta.json();
                        if (carga !== ultimaCarga) return;
                        if (data.length > 200) {
                            estado.textContent = 'El lote supera las 200 vacas por registro. Divídelo en lotes más pequeños.';
                            return;
                        }
                        filas.replaceChildren();
                        for (const id of data) {
                            const fila = plantilla.content.cloneNode(true);
                            fila.querySelector('[data-campo="animal_id"]').value = id;
                            fila.querySelector('[data-campo="litros_producidos"]').value = litros.get(String(id)) ?? '';
                            filas.append(fila);
                        }
                        guardar.disabled = false;
                        estado.textContent = data.length ? data.length + ' vacas cargadas. Ingresa los litros por vaca.' : 'El lote no tiene vacas elegibles.';
                    } catch {
                        if (carga === ultimaCarga) estado.textContent = 'No se pudieron cargar las vacas del lote.';
                    }
                }
                grupo?.addEventListener('change', cargarVacas);
                fecha.addEventListener('change', () => { if (grupo) cargarVacas(); });
                document.querySelector('#cargar-vacas')?.addEventListener('click', cargarVacas);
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
