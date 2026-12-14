@extends('base')
@section('titulo', 'Bodega e insumos')
@section('contenido')
    @php
        $activosPagina = $lista->where('estado', true)->count();
        $bajoMinimoPagina = $lista->filter(fn ($i) => \Brick\Math\BigDecimal::of((string) $i->stock_actual)->isLessThan((string) $i->stock_minimo))->count();
        $hayFiltros = !empty($filtros['buscar']) || !empty($filtros['categoria_insumo_id']) || (isset($filtros['estado']) && $filtros['estado'] !== '') || !empty($filtros['bajo_minimo']);
    @endphp

    <div class="page-head">
        <div>
            <a class="pill-volver" href="{{ route('inicio') }}">← Volver al inicio</a>
            <h1>Bodega e insumos</h1>
            <p class="page-sub">Existencias actuales, alertas de mínimo y libro de movimientos.</p>
        </div>
        <div class="page-actions">
            <a class="boton boton-sec" href="{{ route('bodega.catalogos') }}">Categorías y unidades</a>
            @can('administrar', App\Models\Insumo::class)
                <a class="boton" href="{{ route('insumos.nuevo') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Nuevo insumo
                </a>
            @endcan
        </div>
    </div>

    <div class="kpi-grid">
        <article class="kpi-card" style="--kpi-idx: 0">
            <div class="kpi-top">
                <span>Total insumos</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $lista->total() }}</div>
            <span class="kpi-sub">Según filtro aplicado</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 1">
            <div class="kpi-top">
                <span>Activos</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $activosPagina }}</div>
            <span class="kpi-sub">Disponibles para consumo</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 2">
            <div class="kpi-top">
                <span>Bajo mínimo</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $bajoMinimoPagina }}</div>
            <span class="kpi-sub">Requieren reposición</span>
        </article>
    </div>

    <section>
        <form
            class="filter-bar"
            action="{{ route('insumos.index') }}"
            x-data="{ enviando: false }"
            @submit="enviando = true"
        >
            <label class="search-kbd">Buscar
                <input type="search" name="buscar" placeholder="Código o nombre" maxlength="120" value="{{ $filtros['buscar'] ?? '' }}">
                <kbd>/</kbd>
            </label>
            <label>Categoría
                <select name="categoria_insumo_id">
                    <option value="">Todas</option>
                    @foreach($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(($filtros['categoria_insumo_id'] ?? '') == $categoria->id)>{{ $categoria->nombre }}</option>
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
            <label style="display:flex;align-items:center;gap:8px;padding-bottom:10px">
                <input type="checkbox" name="bajo_minimo" value="1" style="width:auto;margin:0" @checked($filtros['bajo_minimo'] ?? false)>
                <span>Solo bajo mínimo</span>
            </label>
            <div class="filter-actions">
                <button type="submit" :disabled="enviando" x-text="enviando ? 'Filtrando...' : 'Filtrar'">Filtrar</button>
                @if($hayFiltros)
                    <a class="boton boton-sec" href="{{ route('insumos.index') }}">Limpiar filtros</a>
                @endif
            </div>
        </form>

        @if($lista->isNotEmpty())
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Insumo</th>
                            <th>Categoría</th>
                            <th class="num-col">Existencias</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lista as $insumo)
                            @php
                                $bajo = \Brick\Math\BigDecimal::of((string) $insumo->stock_actual)->isLessThan((string) $insumo->stock_minimo);
                            @endphp
                            <tr class="anim-fila" style="--fila-idx: {{ $loop->index }}">
                                <td class="code-col">
                                    <a href="{{ route('insumos.show', $insumo) }}">{{ $insumo->codigo }}</a>
                                </td>
                                <td>{{ $insumo->nombre }}</td>
                                <td>{{ $insumo->categoria?->nombre ?? '—' }}</td>
                                <td class="num-col">
                                    {{ \Brick\Math\BigDecimal::of((string) $insumo->stock_actual)->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} {{ $insumo->unidad->codigo }}
                                    @if($bajo)
                                        <span class="badge badge-borrador" style="margin-left:6px">Bajo mínimo</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $insumo->estado ? 'badge-activa' : 'badge-anulada' }}">
                                        {{ $insumo->estado ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td>
                                    <a class="boton boton-sec boton-sm" href="{{ route('insumos.show', $insumo) }}">Ver ficha</a>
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
                <p>No hay insumos para mostrar.</p>
            </div>
        @endif

        @include('hato.paginas')
    </section>
@endsection
