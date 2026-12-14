@extends('base')
@section('titulo', 'Potreros y corrales')
@section('contenido')
    @php
        $activosPagina = $lista->where('estado', true)->count();
        $ocupacionPagina = $lista->sum('ocupacion');
        $capacidadPagina = $lista->sum('capacidad');
        $hayFiltros = !empty($filtros['buscar']) || !empty($filtros['tipo']) || isset($filtros['estado']) && $filtros['estado'] !== '';
    @endphp

    <div class="page-head">
        <div>
            <a class="pill-volver" href="{{ route('inicio') }}">← Volver al inicio</a>
            <h1>Potreros y corrales</h1>
            <p class="page-sub">Capacidad instalada, ocupación actual y trazabilidad de traslados.</p>
        </div>
    </div>

    <div class="kpi-grid">
        <article class="kpi-card" style="--kpi-idx: 0">
            <div class="kpi-top">
                <span>Total lotes</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $lista->total() }}</div>
            <span class="kpi-sub">Potreros y corrales</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 1">
            <div class="kpi-top">
                <span>Activos</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $activosPagina }}</div>
            <span class="kpi-sub">Habilitados para ingreso</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 2">
            <div class="kpi-top">
                <span>Ocupación</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $ocupacionPagina }} / {{ $capacidadPagina }}</div>
            <span class="kpi-sub">Animales / cupo total</span>
        </article>
    </div>

    @can('administrar', App\Models\Lote::class)
        <section>
            <details @if($errors->any()) open @endif>
                <summary>+ Nuevo lote</summary>
                @include('lotes.formulario', ['lote' => null])
            </details>
        </section>
    @endcan

    <section>
        <form
            class="filter-bar"
            action="{{ route('lotes.index') }}"
            x-data="{ enviando: false }"
            @submit="enviando = true"
        >
            <label class="search-kbd">Buscar
                <input name="buscar" type="search" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Nombre o sector">
                <kbd>/</kbd>
            </label>
            <label>Tipo
                <select name="tipo">
                    <option value="">Todos</option>
                    @foreach(['POTRERO' => 'Potrero', 'CORRAL' => 'Corral'] as $codigo => $nombre)
                        <option value="{{ $codigo }}" @selected(($filtros['tipo'] ?? '') === $codigo)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    <option value="1" @selected(($filtros['estado'] ?? '') === '1')>Activo</option>
                    <option value="0" @selected(($filtros['estado'] ?? '') === '0')>Inactivo</option>
                </select>
            </label>
            <div class="filter-actions">
                <button type="submit" :disabled="enviando" x-text="enviando ? 'Filtrando...' : 'Filtrar'">Filtrar</button>
                @if($hayFiltros)
                    <a class="boton boton-sec" href="{{ route('lotes.index') }}">Limpiar filtros</a>
                @endif
            </div>
        </form>

        @if($lista->isNotEmpty())
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Lote</th>
                            <th>Tipo</th>
                            <th>Ubicación</th>
                            <th class="num-col">Ocupación</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lista as $lote)
                            <tr class="anim-fila" style="--fila-idx: {{ $loop->index }}">
                                <td class="code-col">
                                    <a href="{{ route('lotes.show', $lote) }}">{{ $lote->nombre }}</a>
                                </td>
                                <td>{{ ucfirst(strtolower($lote->tipo)) }}</td>
                                <td>{{ $lote->ubicacion ?: '—' }}</td>
                                <td class="num-col">{{ $lote->ocupacion }} / {{ $lote->capacidad }}</td>
                                <td>
                                    <span class="badge {{ $lote->estado ? 'badge-activa' : 'badge-anulada' }}">
                                        {{ $lote->estado ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td>
                                    <a class="boton boton-sec boton-sm" href="{{ route('lotes.show', $lote) }}">Ver detalle</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <p>No hay lotes para mostrar.</p>
            </div>
        @endif

        @include('hato.paginas')
    </section>
@endsection
