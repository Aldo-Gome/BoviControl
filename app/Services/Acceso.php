<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Acceso
{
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
            $user->save();
            $this->registrar('ALTA_USUARIO', $actor, $user, null, ['rol_id' => $user->rol_id]);

            return $user;
        });
    }

    public function actualizar(User $actor, User $usuario, array $datos): void
    {
        DB::transaction(function () use ($actor, $usuario, $datos) {
            // Serializar cambios que puedan dejar al sistema sin administrador.
            $admin = Rol::where('codigo', 'administrador')->lockForUpdate()->sole();
            $this->autorizar($actor);
            $usuario = User::lockForUpdate()->findOrFail($usuario->id);
            $rol = $this->rolActivo($datos['rol_id']);
            $estado = (bool) $datos['estado'];
            if ($usuario->rol_id === $admin->id && $usuario->estado
                && (! $estado || $rol->id !== $admin->id)
                && ! User::where('rol_id', $admin->id)->where('estado', 1)->whereKeyNot($usuario->id)->exists()) {
                throw ValidationException::withMessages(['estado' => 'Debe quedar al menos un administrador activo.']);
            }

            $usuario->rol_id = $rol->id;
            $usuario->estado = $estado;
            if (! $usuario->isDirty(['rol_id', 'estado'])) {
                return;
            }

            foreach (['rol_id' => 'CAMBIO_ROL', 'estado' => $estado ? 'ACTIVAR' : 'DESACTIVAR'] as $campo => $accion) {
                if ($usuario->isDirty($campo)) {
                    $this->registrar($accion, $actor, $usuario, [$campo => $usuario->getOriginal($campo)], [$campo => $usuario->$campo]);
                }
            }
            $usuario->updated_by = $actor->id;
            $usuario->setRememberToken(Str::random(60));
            $usuario->save();
        });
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
        $web = request()->hasSession();
        if (! request()->attributes->has('operacion_id')) {
            request()->attributes->set('operacion_id', (string) Str::uuid());
        }
        DB::table('auditorias')->insert([
            'user_id' => $actor?->id,
            'modulo' => 'ACCESO',
            'tabla' => $usuario ? 'users' : null,
            'registro_id' => $usuario?->id,
            'accion' => $accion,
            'valores_anteriores' => $antes ? json_encode($antes, JSON_THROW_ON_ERROR) : null,
            'valores_nuevos' => $despues ? json_encode($despues, JSON_THROW_ON_ERROR) : null,
            'direccion_ip' => $web ? request()->ip() : null,
            'origen' => $web ? 'WEB' : 'SISTEMA',
            'operacion_id' => request()->attributes->get('operacion_id'),
        ]);
    }
}
