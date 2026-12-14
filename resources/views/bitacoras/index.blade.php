@extends('base')
@section('titulo', $tipo->titulo())
@section('contenido')
    @php
        $confirmadasPagina = $lista->where('estado', 'CONFIRMADA')->count();
        $borradoresPagina = $lista->where('estado', 'BORRADOR')->count();
        $anuladasPagina = $lista->where('estado', 'ANULADA')->count();
        $hayFiltros = !empty($filtros['buscar']) || !empty($filtros['estado']);
    @endphp

    <div class="page-head">
        <div>
            <a class="pill-volver" href="{{ route('inicio') }}">← Volver al inicio</a>
            <h1>{{ $tipo->titulo() }}</h1>
            <p class="page-sub">
                {{ $tipo === App\Enums\TipoBitacora::Alimentacion ? 'Control de raciones por lote y salidas de inventario.' : 'Atenciones clínicas, vacunaciones y seguimientos sanitarios.' }}
            </p>
        </div>
        <div class="page-actions">
            @if($tipo === App\Enums\TipoBitacora::Sanidad)
                <a class="boton boton-sec" href="{{ route('eventos-sanitarios.index') }}">Tipos de evento sanitario</a>
            @endif
            <a class="boton" href="{{ route('bitacoras.nueva', $tipo) }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Nueva bitácora
            </a>
        </div>
    </div>

    <div class="kpi-grid">
        <article class="kpi-card" style="--kpi-idx: 0">
            <div class="kpi-top">
                <span>Total bitácoras</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $lista->total() }}</div>
            <span class="kpi-sub">Registros filtrados</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 1">
            <div class="kpi-top">
                <span>Confirmadas</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $confirmadasPagina }}</div>
            <span class="kpi-sub">Aplicadas en historial</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 2">
            <div class="kpi-top">
                <span>Borradores</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $borradoresPagina }}</div>
            <span class="kpi-sub">Pendientes de confirmar</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 3">
            <div class="kpi-top">
                <span>Anuladas</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $anuladasPagina }}</div>
            <span class="kpi-sub">Con contrapartida</span>
        </article>
    </div>

    <section>
        <form
            class="filter-bar"
            action="{{ route('bitacoras.index', $tipo) }}"
            x-data="{ enviando: false }"
            @submit="enviando = true"
        >
            <label class="search-kbd">Buscar en observación
                <input name="buscar" type="search" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Ej. Ración matutina o vacuna">
                <kbd>/</kbd>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    @foreach(['BORRADOR' => 'Borrador', 'CONFIRMADA' => 'Confirmada', 'ANULADA' => 'Anulada'] as $estado => $nombre)
                        <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <div class="filter-actions">
                <button type="submit" :disabled="enviando" x-text="enviando ? 'Filtrando...' : 'Filtrar'">Filtrar</button>
                @if($hayFiltros)
                    <a class="boton boton-sec" href="{{ route('bitacoras.index', $tipo) }}">Limpiar filtros</a>
                @endif
            </div>
        </form>

        @if($lista->isNotEmpty())
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Bitácora</th>
                            <th>Fecha y hora (Finca)</th>
                            <th>Observación</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lista as $bitacora)
                            @php
                                $badgeClase = match ($bitacora->estado) {
                                    'CONFIRMADA' => 'badge-confirmada',
                                    'BORRADOR' => 'badge-borrador',
                                    default => 'badge-anulada',
                                };
                            @endphp
                            <tr class="anim-fila" style="--fila-idx: {{ $loop->index }}">
                                <td class="code-col">
                                    <a href="{{ route('bitacoras.show', [$tipo, $bitacora->id]) }}">Bitácora #{{ $bitacora->id }}</a>
                                </td>
                                <td>{{ \Carbon\CarbonImmutable::parse($bitacora->fecha, 'UTC')->setTimezone(App\Services\Bitacoras::ZONA)->format('d/m/Y · H:i') }}</td>
                                <td>{{ $bitacora->observacion ?: '—' }}</td>
                                <td>
                                    <span class="badge {{ $badgeClase }}">{{ ucfirst(strtolower($bitacora->estado)) }}</span>
                                </td>
                                <td>
                                    <a class="boton boton-sec boton-sm" href="{{ route('bitacoras.show', [$tipo, $bitacora->id]) }}">Ver detalle</a>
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
                <p>No hay bitácoras para mostrar.</p>
                @if($hayFiltros)
                    <a class="boton boton-sec boton-sm" href="{{ route('bitacoras.index', $tipo) }}">Ver todas las bitácoras</a>
                @endif
            </div>
        @endif

        @include('hato.paginas')
    </section>
@endsection
