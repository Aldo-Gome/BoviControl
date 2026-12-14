@extends('base')
@section('titulo', 'Hato y animales')
@section('contenido')
    @php
        $activosPagina = $animales->where('estado', 'ACTIVO')->count();
        $hembrasPagina = $animales->where('sexo', 'H')->count();
        $machosPagina = $animales->where('sexo', 'M')->count();
        $hayFiltros = (bool) array_filter($filtros);
    @endphp

    <div class="page-head">
        <div>
            <a class="pill-volver" href="{{ route('inicio') }}">← Volver al inicio</a>
            <h1>Hato y animales</h1>
            <p class="page-sub">Registro individual por arete, clasificación productiva y genealogía.</p>
        </div>
        <div class="page-actions">
            @can('catalogos', App\Models\Animal::class)
                <a class="boton boton-sec" href="{{ route('hato.catalogos') }}">Gestionar catálogos</a>
            @endcan
            <a class="boton" href="{{ route('hato.nuevo') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Registrar animal
            </a>
        </div>
    </div>

    <div class="kpi-grid">
        <article class="kpi-card" style="--kpi-idx: 0">
            <div class="kpi-top">
                <span>Total en hato</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21c-4.5 0-8-3-8-7.5C4 9 7.5 6 12 6s8 3 8 7.5c0 4.5-3.5 7.5-8 7.5Z"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $animales->total() }}</div>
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
            <span class="kpi-sub">Disponibles en finca</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 2">
            <div class="kpi-top">
                <span>Hembras</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="9" r="5"/><path d="M12 14v7m-3-3h6"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $hembrasPagina }}</div>
            <span class="kpi-sub">Vacas y terneras</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 3">
            <div class="kpi-top">
                <span>Machos</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="14" r="5"/><path d="M19 5l-5.4 5.4M19 5h-5m5 0v5"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $machosPagina }}</div>
            <span class="kpi-sub">Toros, novillos y terneros</span>
        </article>
    </div>

    <section>
        <form
            class="filter-bar"
            action="{{ route('hato') }}"
            x-data="{ enviando: false }"
            @submit="enviando = true"
        >
            <label class="search-kbd">Buscar
                <input type="search" name="buscar" placeholder="Arete o alias" maxlength="80" value="{{ $filtros['buscar'] ?? '' }}">
                <kbd>/</kbd>
            </label>
            <label>Sexo
                <select name="sexo">
                    <option value="">Ambos</option>
                    <option value="H" @selected(($filtros['sexo'] ?? '') === 'H')>Hembra</option>
                    <option value="M" @selected(($filtros['sexo'] ?? '') === 'M')>Macho</option>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    <option value="ACTIVO" @selected(($filtros['estado'] ?? '') === 'ACTIVO')>Activo</option>
                    <option value="VENDIDO" @selected(($filtros['estado'] ?? '') === 'VENDIDO')>Vendido</option>
                </select>
            </label>
            @foreach(App\Enums\CatalogoHato::cases() as $tipo)
                <label>{{ $tipo->titulo() }}
                    <select name="{{ $tipo->campo() }}">
                        <option value="">Cualquiera</option>
                        @foreach($opciones[$tipo->value] as $opcion)
                            <option value="{{ $opcion->id }}" @selected(($filtros[$tipo->campo()] ?? '') == $opcion->id)>{{ $opcion->nombre }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <div class="filter-actions">
                <button type="submit" :disabled="enviando" x-text="enviando ? 'Buscando...' : 'Buscar'">Buscar</button>
                @if($hayFiltros)
                    <a class="boton boton-sec" href="{{ route('hato') }}">Limpiar filtros</a>
                @endif
            </div>
        </form>

        @if($animales->isNotEmpty())
            <div class="tabla-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Arete</th>
                            <th>Alias</th>
                            <th>Sexo</th>
                            <th>Categoría</th>
                            <th>Raza</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($animales as $animal)
                            @php
                                $badgeClase = $animal->estado === 'ACTIVO' ? 'badge-activa' : 'badge-borrador';
                            @endphp
                            <tr class="anim-fila" style="--fila-idx: {{ $loop->index }}">
                                <td class="code-col">
                                    <a href="{{ route('hato.show', $animal) }}">{{ $animal->arete }}</a>
                                </td>
                                <td>{{ $animal->alias ?: '—' }}</td>
                                <td>{{ $animal->sexo === 'H' ? 'Hembra' : 'Macho' }}</td>
                                <td>{{ $animal->categoria->nombre }}</td>
                                <td>{{ $animal->raza->nombre }}</td>
                                <td>
                                    <span class="badge {{ $badgeClase }}">{{ ucfirst(strtolower($animal->estado)) }}</span>
                                </td>
                                <td>
                                    <a class="boton boton-sec boton-sm" href="{{ route('hato.show', $animal) }}">Ver ficha completa</a>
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
                <p>{{ ! $hayFiltros ? 'Aún no hay animales registrados.' : 'No hay coincidencias para esta búsqueda.' }}</p>
            </div>
        @endif

        @include('hato.paginas', ['lista' => $animales])
    </section>
@endsection
