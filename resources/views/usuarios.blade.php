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
        <p>Al cambiar el rol o el estado se cerrarán las sesiones de esa cuenta.</p>
        @foreach($usuarios as $usuario)
            <form class="fila" method="post" action="{{ route('usuarios.update', $usuario) }}">
                @csrf
                @method('PATCH')
                <div><strong>{{ $usuario->name }}</strong><br>{{ $usuario->username }}</div>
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
        @endforeach
    </section>
    <section>
        <h2>Últimos eventos de acceso</h2>
        <table>
            <thead><tr><th>Fecha local</th><th>Acción</th><th>Responsable</th><th>Cuenta</th></tr></thead>
            <tbody>
                @foreach($eventos as $evento)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($evento->created_at, 'UTC')->setTimezone('America/Tegucigalpa')->format('d/m/Y H:i') }}</td>
                        <td>{{ str_replace('_', ' ', $evento->accion) }}</td>
                        <td>{{ $evento->actor ?? '—' }}</td><td>{{ $evento->destino ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
