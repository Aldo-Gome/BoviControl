@extends('base')
@section('titulo', 'Facturación')
@section('contenido')
    @php
        $emitidasPagina = $lista->where('estado', 'EMITIDA')->count();
        $borradoresPagina = $lista->where('estado', 'BORRADOR')->count();
        $montoPagina = $lista->where('estado', '!=', 'ANULADA')->reduce(
            fn (\Brick\Math\BigDecimal $suma, $f) => $suma->plus((string) $f->total),
            \Brick\Math\BigDecimal::zero()
        )->toScale(2, \Brick\Math\RoundingMode::HalfUp);
        $hayFiltros = !empty($filtros['buscar']) || !empty($filtros['estado']) || !empty($filtros['cliente_id']);
    @endphp

    <div class="page-head">
        <div>
            <a class="pill-volver" href="{{ route('inicio') }}">← Volver al inicio</a>
            <h1>{{ ($filtros['canal'] ?? null) === 'ganado' ? 'Venta de ganado' : 'Facturación' }}</h1>
            <p class="page-sub">Comprobantes en HNL, cobros y cartera de leche y ganado.</p>
        </div>
        <div class="page-actions">
            <a class="boton boton-sec" href="{{ route('facturacion.leche.index') }}">Venta de leche</a>
            <a class="boton boton-sec" href="{{ route('facturacion.ganado') }}">Venta de ganado</a>
            <a class="boton boton-sec" href="{{ route('facturacion.clientes') }}">Clientes</a>
            <a class="boton boton-sec" href="{{ route('facturacion.catalogos') }}">Productos, series y métodos</a>
            <a class="boton" href="{{ route('facturacion.nueva') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Nueva venta de ganado
            </a>
        </div>
    </div>

    <div class="kpi-grid">
        <article class="kpi-card">
            <div class="kpi-top">
                <span>Total comprobantes</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 3 2V2H4Z"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $lista->total() }}</div>
            <span class="kpi-sub">Registros según filtro actual</span>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span>Emitidas</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $emitidasPagina }}</div>
            <span class="kpi-sub">Con numeración asignada</span>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span>Borradores</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $borradoresPagina }}</div>
            <span class="kpi-sub">Pendientes de emisión</span>
        </article>

        <article class="kpi-card">
            <div class="kpi-top">
                <span>Monto activo</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </span>
            </div>
            <div class="kpi-val">HNL {{ $montoPagina }}</div>
            <span class="kpi-sub">Excluye facturas anuladas</span>
        </article>
    </div>

    <section>
        <form
            class="filter-bar"
            action="{{ route(($filtros['canal'] ?? null) === 'ganado' ? 'facturacion.ganado' : 'facturacion.index') }}"
            x-data="{ enviando: false }"
            @submit="enviando = true"
        >
            <label class="search-kbd">Buscar
                <input name="buscar" type="search" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Número o nombre de cliente">
                <kbd>/</kbd>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    @foreach(['BORRADOR' => 'Borrador', 'EMITIDA' => 'Emitida', 'ANULADA' => 'Anulada'] as $estado => $nombre)
                        <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label>Cliente
                <select name="cliente_id">
                    <option value="">Todos</option>
                    @foreach($clientes as $cliente)
                        <option value="{{ $cliente->id }}" @selected(($filtros['cliente_id'] ?? '') == $cliente->id)>{{ $cliente->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <div class="filter-actions">
                <button type="submit" :disabled="enviando" x-text="enviando ? 'Filtrando...' : 'Filtrar'">Filtrar</button>
                @if($hayFiltros)
                    <a class="boton boton-sec" href="{{ route('facturacion.index') }}">Limpiar filtros</a>
                @endif
            </div>
        </form>

        @if($lista->isNotEmpty())
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Comprobante</th>
                            <th>Serie</th>
                            <th>Cliente</th>
                            <th>Estado</th>
                            <th class="num-col">Total (HNL)</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lista as $factura)
                            @php
                                $badgeClase = match ($factura->estado) {
                                    'EMITIDA' => 'badge-emitida',
                                    'BORRADOR' => 'badge-borrador',
                                    default => 'badge-anulada',
                                };
                            @endphp
                            <tr class="anim-fila" style="--fila-idx: {{ $loop->index }}">
                                <td class="code-col">
                                    <a href="{{ route('facturacion.show', $factura) }}">
                                        {{ $factura->numero_factura ?: 'Borrador #'.$factura->id }}
                                    </a>
                                </td>
                                <td class="code-col">{{ $factura->serie?->prefijo ?? '—' }}</td>
                                <td>{{ $factura->cliente_nombre ?: ($factura->cliente?->nombre ?? '—') }}</td>
                                <td>
                                    <span class="badge {{ $badgeClase }}">{{ ucfirst(strtolower($factura->estado)) }}</span>
                                </td>
                                <td class="num-col">{{ $factura->moneda }} {{ number_format((float) $factura->total, 2, '.', '') }}</td>
                                <td>
                                    <a class="boton boton-sec boton-sm" href="{{ route('facturacion.show', $factura) }}">Ver detalle</a>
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
                <p>No hay facturas que coincidan con los filtros seleccionados.</p>
                @if($hayFiltros)
                    <a class="boton boton-sec boton-sm" href="{{ route('facturacion.index') }}">Ver todas las facturas</a>
                @endif
            </div>
        @endif

        @include('hato.paginas')
    </section>
@endsection
