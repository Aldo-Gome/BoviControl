<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Acceso
{
    public function __construct(private Auditoria $auditoria) {}

    public function crear(array $datos, ?User $actor): User
    {
        return DB::transaction(function () use ($datos, $actor) {
            $admin = Rol::where('codigo', 'administrador')->where('estado', 1)->lockForUpdate()->sole();
            if ($actor) {
                $this->autorizar($actor);
            } elseif (User::where('rol_id', $admin->id)->exists()) {
                throw ValidationException::withMessages(['username' => 'Ya existe un administrador.']);
            }

            $user = new User(['name' => $datos['name'], 'email' => $datos['email'], 'username' => $datos['username']]);
            $user->password = Hash::make($datos['password']);
            $user->rol_id = $actor ? $this->rolActivo($datos['rol_id'])->id : $admin->id;
            $user->created_by = $actor?->id;
            try {
                $user->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['username' => 'El usuario o correo ya está registrado.'])->status(409);
            }
            $this->registrar('ALTA_USUARIO', $actor, $user, null, ['rol_id' => $user->rol_id]);

            return $user->refresh();
        });
    }

    public function actualizar(User $actor, User $usuario, array $datos): User
    {
        return DB::transaction(function () use ($actor, $usuario, $datos) {
            // Serializar cambios que puedan dejar al sistema sin administrador.
            $admin = Rol::where('codigo', 'administrador')->lockForUpdate()->sole();
            $this->autorizar($actor);
            $usuario = User::lockForUpdate()->findOrFail($usuario->id);
            $rol = $this->rolActivo($datos['rol_id'] ?? $usuario->rol_id);
            $estado = (bool) ($datos['estado'] ?? $usuario->estado);
            if ($usuario->rol_id === $admin->id && $usuario->estado
                && (! $estado || $rol->id !== $admin->id)
                && ! User::where('rol_id', $admin->id)->where('estado', 1)->whereKeyNot($usuario->id)->exists()) {
                throw ValidationException::withMessages(['estado' => 'Debe quedar al menos un administrador activo.'])->status(409);
            }

            $usuario->rol_id = $rol->id;
            $usuario->estado = $estado;
            if (! $usuario->isDirty(['rol_id', 'estado'])) {
                return $usuario;
            }

            foreach (['rol_id' => 'CAMBIO_ROL', 'estado' => $estado ? 'ACTIVAR' : 'DESACTIVAR'] as $campo => $accion) {
                if ($usuario->isDirty($campo)) {
                    $this->registrar($accion, $actor, $usuario, [$campo => $usuario->getOriginal($campo)], [$campo => $usuario->$campo]);
                }
            }
            $this->guardarYRevocar($usuario, $actor);

            return $usuario;
        });
    }

    public function cambiarClave(User $actor, #[\SensitiveParameter] array $datos): User
    {
        return DB::transaction(function () use ($actor, $datos) {
            $usuario = User::lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($usuario)->authorize('cambiarClave', $usuario);
            if (! Hash::check($datos['current_password'], $usuario->password)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
            }

            $usuario->password = Hash::make($datos['password']);
            $this->guardarYRevocar($usuario, $usuario);
            $this->registrar('CAMBIO_CLAVE', $usuario, $usuario);

            return $usuario;
        });
    }

    private function guardarYRevocar(User $usuario, User $actor): void
    {
        $usuario->updated_by = $actor->id;
        $usuario->setRememberToken(Str::random(60));
        $usuario->save();
        $usuario->tokens()->delete();
    }

    private function autorizar(User $actor): void
    {
        Gate::forUser(User::lockForUpdate()->findOrFail($actor->id))->authorize('administrar', User::class);
    }

    private function rolActivo(int $id): Rol
    {
        return Rol::where('estado', 1)->lockForUpdate()->findOrFail($id);
    }

    public function registrar(string $accion, ?User $actor, ?User $usuario = null, ?array $antes = null, ?array $despues = null): void
    {
        $this->auditoria->registrar('ACCESO', $accion, $actor, $usuario ? 'users' : null, $usuario?->id, $antes, $despues);
    }
}
