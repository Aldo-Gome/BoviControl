@extends('base')
@section('titulo', 'Usuarios y auditoría')
@section('contenido')
    <a href="{{ route('inicio') }}">← Inicio</a>
    <h1>Usuarios y auditoría</h1>
    <section>
        <details @if(old('email')) open @endif>
            <summary>Crear cuenta</summary>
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
        <form class="rejilla" action="{{ route('usuarios') }}" method="get">
            <label>Buscar<input type="search" name="buscar" placeholder="Nombre, usuario o correo" maxlength="120" value="{{ $filtros['buscar'] ?? '' }}"></label>
            <label>Rol<select name="rol">
                <option value="">Todos los roles</option>
                @foreach($catalogo as $rol)
                    <option value="{{ $rol->codigo }}" @selected(($filtros['rol'] ?? '') === $rol->codigo)>{{ $rol->nombre }} ({{ $rol->codigo }})</option>
                @endforeach
            </select></label>
            <label>Estado de cuenta<select name="estado">
                <option value="">Todos los estados</option>
                <option value="1" @selected(($filtros['estado'] ?? '') === '1')>Activa</option>
                <option value="0" @selected(($filtros['estado'] ?? '') === '0')>Inactiva</option>
            </select></label>
            <button>Filtrar</button>
            <a href="{{ route('usuarios') }}">Limpiar filtros</a>
        </form>
        <p>Al cambiar el rol o el estado se cerrarán las sesiones y se revocarán los tokens de esa cuenta.</p>
        @forelse($usuarios as $usuario)
            <form class="fila" method="post" action="{{ route('usuarios.update', $usuario) }}">
                @csrf
                @method('PATCH')
                <div><a href="{{ route('usuarios.show', $usuario) }}"><strong>{{ $usuario->name }}</strong></a><br>{{ $usuario->username }}</div>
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
                <button>Guardar</button>
            </form>
        @empty
            <p>No se encontraron cuentas en esta página.</p>
        @endforelse
        <nav class="acciones" aria-label="Páginas de usuarios">
            @if($usuarios->previousPageUrl())<a href="{{ $usuarios->previousPageUrl() }}">← Anterior</a>@endif
            <span>{{ $usuarios->total() }} cuentas · Página {{ $usuarios->currentPage() }} de {{ $usuarios->lastPage() }}</span>
            @if($usuarios->nextPageUrl())<a href="{{ $usuarios->nextPageUrl() }}">Siguiente →</a>@endif
        </nav>
    </section>
    <section>
        <h2>Últimos eventos de acceso</h2>
        <table>
            <thead><tr><th>Fecha local</th><th>Origen</th><th>Acción</th><th>Responsable</th><th>Cuenta</th></tr></thead>
            <tbody>
                @foreach($eventos as $evento)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($evento->created_at, 'UTC')->setTimezone('America/Tegucigalpa')->format('d/m/Y H:i') }}</td>
                        <td>{{ $evento->origen }}</td>
                        <td>{{ str_replace('_', ' ', $evento->accion) }}</td>
                        <td>{{ $evento->actor ?? '—' }}</td><td>{{ $evento->destino ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
