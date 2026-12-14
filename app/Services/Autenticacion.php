<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class Autenticacion
{
    public function __construct(private Acceso $acceso) {}

    public function ingresarWeb(#[\SensitiveParameter] array $credenciales): User
    {
        return $this->ingresar($credenciales, fn (User $usuario) => $usuario);
    }

    public function emitirToken(#[\SensitiveParameter] array $credenciales): NewAccessToken
    {
        return $this->ingresar($credenciales, fn (User $usuario) => $usuario->createToken(
            'BoviControl API', ['*'], now()->addMinutes(config('sanctum.expiration')),
        ));
    }

    private function ingresar(#[\SensitiveParameter] array $credenciales, Closure $resultado): User|NewAccessToken
    {
        // Verificar el hash antes de tomar el bloqueo. Comprobar de nuevo la versión
        // de las credenciales una vez serializados el ingreso y la revocación.
        $candidato = (new Timebox)->call(function (Timebox $tiempo) use ($credenciales) {
            $user = User::where('username', $credenciales['username'])->first();
            if (! $user || ! Hash::check($credenciales['password'], $user->password)) {
                return null;
            }
            $tiempo->returnEarly();

            return $user;
        }, 200000);

        if ($candidato) {
            $ingreso = DB::transaction(function () use ($candidato, $credenciales, $resultado) {
                $usuario = User::lockForUpdate()->find($candidato->id);
                if (! $usuario || $usuario->password !== $candidato->password
                    || $usuario->firmaAcceso() !== $candidato->firmaAcceso() || ! $usuario->habilitado()) {
                    return null;
                }

                if (Hash::needsRehash($usuario->password)) {
                    $usuario->password = Hash::make($credenciales['password']);
                }
                $usuario->ultimo_acceso_at = now();
                $usuario->save();
                $valor = $resultado($usuario);
                $this->acceso->registrar('LOGIN', $usuario, $usuario);

                return $valor;
            });

            if ($ingreso !== null) {
                return $ingreso;
            }
        }

        $this->acceso->registrar('LOGIN_FALLIDO', null);
        throw new AuthenticationException;
    }

    public function cerrarToken(User $usuario): void
    {
        $token = $usuario->currentAccessToken();
        if (! $token instanceof PersonalAccessToken) {
            throw new AuthenticationException;
        }

        DB::transaction(function () use ($usuario, $token) {
            if ($usuario->tokens()->whereKey($token->getKey())->delete() !== 1) {
                throw new AuthenticationException;
            }
            $this->acceso->registrar('LOGOUT', $usuario, $usuario);
        });
    }
}
