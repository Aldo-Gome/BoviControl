@extends('base')
@section('titulo', 'Usuarios y auditoría')
@section('contenido')
    @php
        $activasPagina = $usuarios->where('estado', true)->count();
        $inactivasPagina = $usuarios->where('estado', false)->count();
        $hayFiltros = !empty($filtros['buscar']) || !empty($filtros['rol']) || (isset($filtros['estado']) && $filtros['estado'] !== '');
    @endphp

    <div class="page-head">
        <div>
            <a class="pill-volver" href="{{ route('inicio') }}">← Volver al inicio</a>
            <h1>Usuarios y auditoría</h1>
            <p class="page-sub">Administración de cuentas, roles de acceso y registro de eventos.</p>
        </div>
    </div>

    <div class="kpi-grid">
        <article class="kpi-card" style="--kpi-idx: 0">
            <div class="kpi-top">
                <span>Total cuentas</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $usuarios->total() }}</div>
            <span class="kpi-sub">Según filtro aplicado</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 1">
            <div class="kpi-top">
                <span>Activas</span>
                <span class="kpi-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $activasPagina }}</div>
            <span class="kpi-sub">Con acceso habilitado</span>
        </article>

        <article class="kpi-card" style="--kpi-idx: 2">
            <div class="kpi-top">
                <span>Inactivas</span>
                <span class="kpi-icon oro" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                </span>
            </div>
            <div class="kpi-val">{{ $inactivasPagina }}</div>
            <span class="kpi-sub">Sesiones bloqueadas</span>
        </article>
    </div>

    <section>
        <details @if(old('email')) open @endif>
            <summary>+ Crear cuenta</summary>
            <form class="rejilla" method="post" action="{{ route('usuarios.store') }}">
                @csrf
                <label>Nombre<input name="name" value="{{ old('name') }}" required maxlength="120"></label>
                <label>Usuario<input name="username" value="{{ old('username') }}" required maxlength="50" pattern="[a-zA-Z0-9_\-]+"></label>
                <label>Correo<input type="email" name="email" value="{{ old('email') }}" required></label>
                <label>Rol<select name="rol_id" required>
                    <option value="">Selecciona un rol</option>
                    @foreach($roles as $rol)
                        <option value="{{ $rol->id }}" @selected(old('rol_id') == $rol->id)>{{ $rol->nombre }}</option>
                    @endforeach
                </select></label>
                <label>Contraseña (mín. 12 caracteres)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
                <label>Repite la contraseña<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
                <button>Crear cuenta</button>
            </form>
        </details>
    </section>

    <section>
        <h2>Acceso por usuario</h2>
        <form
            class="filter-bar"
            action="{{ route('usuarios') }}"
            method="get"
            x-data="{ enviando: false }"
            @submit="enviando = true"
        >
            <label class="search-kbd">Buscar
                <input type="search" name="buscar" placeholder="Nombre, usuario o correo" maxlength="120" value="{{ $filtros['buscar'] ?? '' }}">
                <kbd>/</kbd>
            </label>
            <label>Rol
                <select name="rol">
                    <option value="">Todos los roles</option>
                    @foreach($catalogo as $rol)
                        <option value="{{ $rol->codigo }}" @selected(($filtros['rol'] ?? '') === $rol->codigo)>{{ $rol->nombre }} ({{ $rol->codigo }})</option>
                    @endforeach
                </select>
            </label>
            <label>Estado de cuenta
                <select name="estado">
                    <option value="">Todos los estados</option>
                    <option value="1" @selected(($filtros['estado'] ?? '') === '1')>Activa</option>
                    <option value="0" @selected(($filtros['estado'] ?? '') === '0')>Inactiva</option>
                </select>
            </label>
            <div class="filter-actions">
                <button type="submit" :disabled="enviando" x-text="enviando ? 'Filtrando...' : 'Filtrar'">Filtrar</button>
                @if($hayFiltros)
                    <a class="boton boton-sec" href="{{ route('usuarios') }}">Limpiar filtros</a>
                @endif
            </div>
        </form>
        <p class="page-sub" style="margin-bottom:14px">Al cambiar el rol o el estado se cerrarán las sesiones y se revocarán los tokens de esa cuenta.</p>
        @forelse($usuarios as $usuario)
            <form class="fila anim-fila" style="--fila-idx: {{ $loop->index }}" method="post" action="{{ route('usuarios.update', $usuario) }}">
                @csrf
                @method('PATCH')
                <div>
                    <a href="{{ route('usuarios.show', $usuario) }}"><strong>{{ $usuario->name }}</strong></a>
                    <br><span style="color:var(--color-muted-foreground);font-size:13px">{{ $usuario->username }}</span>
                </div>
                <label>Rol<select name="rol_id" required>
                    @if(!$usuario->rol->estado)<option value="">Rol inactivo</option>@endif
                    @foreach($roles as $rol)
                        <option value="{{ $rol->id }}" @selected($usuario->rol_id === $rol->id)>{{ $rol->nombre }}</option>
                    @endforeach
                </select></label>
                <label>Estado<select name="estado">
                    <option value="1" @selected($usuario->estado)>Activo</option>
                    <option value="0" @selected(!$usuario->estado)>Inactivo</option>
                </select></label>
                <button class="boton-oliva boton-sm">Guardar</button>
            </form>
        @empty
            <div class="empty-state"><p>No se encontraron cuentas en esta página.</p></div>
        @endforelse
        <nav class="acciones" aria-label="Páginas de usuarios">
            @if($usuarios->previousPageUrl())<a class="boton boton-sec boton-sm" href="{{ $usuarios->previousPageUrl() }}">← Anterior</a>@endif
            <span style="color:var(--color-muted-foreground);font-size:13.5px">{{ $usuarios->total() }} cuentas · Página {{ $usuarios->currentPage() }} de {{ $usuarios->lastPage() }}</span>
            @if($usuarios->nextPageUrl())<a class="boton boton-sec boton-sm" href="{{ $usuarios->nextPageUrl() }}">Siguiente →</a>@endif
        </nav>
    </section>

    <section>
        <h2>Últimos eventos de acceso</h2>
        <div class="tabla-wrap">
            <table>
                <thead><tr><th>Fecha local</th><th>Origen</th><th>Acción</th><th>Responsable</th><th>Cuenta</th></tr></thead>
                <tbody>
                    @foreach($eventos as $evento)
                        <tr class="anim-fila" style="--fila-idx: {{ $loop->index }}">
                            <td>{{ \Carbon\Carbon::parse($evento->created_at, 'UTC')->setTimezone('America/Tegucigalpa')->format('d/m/Y H:i') }}</td>
                            <td><span class="badge badge-borrador">{{ $evento->origen }}</span></td>
                            <td>{{ str_replace('_', ' ', $evento->accion) }}</td>
                            <td>{{ $evento->actor ?? '—' }}</td>
                            <td>{{ $evento->destino ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
