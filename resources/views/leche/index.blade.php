@extends('base')
@section('titulo', 'Producción lechera')
@section('contenido')
    @php
        $confirmadasPagina = $lista->where('estado', 'CONFIRMADA')->count();
        $produccionPagina = $lista->reduce(
            fn (\Brick\Math\BigDecimal $suma, $e) => $suma->plus((string) ($e->produccion_total ?? 0)),
            \Brick\Math\BigDecimal::zero()
        )->toScale(2, \Brick\Math\RoundingMode::HalfUp);
        $disponiblePagina = $lista->reduce(
            fn (\Brick\Math\BigDecimal $suma, $e) => $suma->plus((string) ($e->produccion_total ?? 0))->minus((string) ($e->litros_aplicados_total ?? 0)),
            \Brick\Math\BigDecimal::zero()
        )->toScale(2, \Brick\Math\RoundingMode::HalfUp);
        $hayFiltros = !empty($filtros['lote_ganado_id']) || !empty($filtros['lote_id']) || !empty($filtros['turno']) || !empty($filtros['estado']) || !empty($filtros['fecha_desde']) || !empty($filtros['fecha_hasta']);
    @endphp

    <div class="page-head">
        <div>
            <a class="pill-volver" href="{{ route('inicio') }}">← Volver al inicio</a>
            <h1>Producción lechera</h1>
            <p class="page-sub">Registro de ordeños AM/PM por lote y disponibilidad para facturación.</p>
        </div>
        <div class="page-actions">
            <a class="boton" href="{{ route('leche.nueva') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Nuevo registro de ordeño
            </a>
        </div>
    </div>

    <div class="kpi-grid">
        <article class="kpi-card" style="--kpi-idx: 0">
            <div class="kpi-top">
                <span>Total ordeños</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2h8l1 4v14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V6l1-4Z"/><path d="M7 10h10"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $lista->total() }}</div>
            <span class="kpi-sub">Según filtro aplicado</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 1">
            <div class="kpi-top">
                <span>Confirmadas</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $confirmadasPagina }}</div>
            <span class="kpi-sub">Listas para facturar</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 2">
            <div class="kpi-top">
                <span>Producción</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $produccionPagina }} L</div>
            <span class="kpi-sub">Litros registrados</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 3">
            <div class="kpi-top">
                <span>Sin facturar</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $disponiblePagina }} L</div>
            <span class="kpi-sub">Saldo sin facturar</span>
        </article>
    </div>

    <section>
        <form
            class="filter-bar"
            action="{{ route('leche.index') }}"
            x-data="{ enviando: false }"
            @submit="enviando = true"
        >
            <label>Ubicación histórica
                <select name="lote_id">
                    <option value="">Todos</option>
                    @foreach($lotes as $lote)
                        <option value="{{ $lote->id }}" @selected(($filtros['lote_id'] ?? '') == $lote->id)>{{ $lote->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label>Lote de ganado
                <select name="lote_ganado_id">
                    <option value="">Todos</option>
                    @foreach($grupos as $grupo)
                        <option value="{{ $grupo->id }}" @selected(($filtros['lote_ganado_id'] ?? '') == $grupo->id)>{{ $grupo->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label>Turno
                <select name="turno">
                    <option value="">Todos</option>
                    @foreach(['AM', 'PM'] as $turno)
                        <option value="{{ $turno }}" @selected(($filtros['turno'] ?? '') === $turno)>{{ $turno }}</option>
                    @endforeach
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    @foreach(['BORRADOR' => 'Borrador', 'CONFIRMADA' => 'Confirmada', 'ANULADA' => 'Anulada'] as $estado => $nombre)
                        <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label>Desde<input type="date" name="fecha_desde" value="{{ $filtros['fecha_desde'] ?? '' }}"></label>
            <label>Hasta<input type="date" name="fecha_hasta" value="{{ $filtros['fecha_hasta'] ?? '' }}"></label>
            <div class="filter-actions">
                <button type="submit" :disabled="enviando" x-text="enviando ? 'Filtrando...' : 'Filtrar'">Filtrar</button>
                @if($hayFiltros)
                    <a class="boton boton-sec" href="{{ route('leche.index') }}">Limpiar filtros</a>
                @endif
            </div>
        </form>

        @if($lista->isNotEmpty())
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Ordeño</th>
                            <th>Fecha</th>
                            <th>Turno</th>
                            <th>Lote</th>
                            <th>Estado</th>
                            <th class="num-col">Producción (L)</th>
                            <th class="num-col">Sin facturar (L)</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lista as $entrega)
                            @php
                                $produccion = \Brick\Math\BigDecimal::of((string) ($entrega->produccion_total ?? 0));
                                $aplicados = \Brick\Math\BigDecimal::of((string) ($entrega->litros_aplicados_total ?? 0));
                                $disponible = $produccion->minus($aplicados);
                                $badgeClase = match ($entrega->estado) {
                                    'CONFIRMADA' => 'badge-confirmada',
                                    'BORRADOR' => 'badge-borrador',
                                    default => 'badge-anulada',
                                };
                            @endphp
                            <tr class="anim-fila" style="--fila-idx: {{ $loop->index }}">
                                <td class="code-col">
                                    <a href="{{ route('leche.show', $entrega) }}">Ordeño #{{ $entrega->id }}</a>
                                </td>
                                <td>{{ $entrega->fecha }}</td>
                                <td><strong>{{ $entrega->turno }}</strong></td>
                                <td>{{ $entrega->loteGanado?->nombre ?? $entrega->lote?->nombre ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $badgeClase }}">{{ ucfirst(strtolower($entrega->estado)) }}</span>
                                </td>
                                <td class="num-col">{{ $produccion->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} L</td>
                                <td class="num-col">{{ $disponible->toScale(2, \Brick\Math\RoundingMode::HalfUp) }} L</td>
                                <td>
                                    <a class="boton boton-sec boton-sm" href="{{ route('leche.show', $entrega) }}">Ver detalle</a>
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
                <p>No hay entregas de leche para mostrar.</p>
                @if($hayFiltros)
                    <a class="boton boton-sec boton-sm" href="{{ route('leche.index') }}">Ver todas las entregas</a>
                @endif
            </div>
        @endif

        @include('hato.paginas')
    </section>
@endsection
