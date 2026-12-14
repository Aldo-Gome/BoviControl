<?php

namespace App\Policies;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class UserPolicy
{
    public function sesionPropia(User $actor): bool
    {
        $token = $actor->currentAccessToken();

        return $token instanceof PersonalAccessToken && $actor->is($token->tokenable);
    }

    public function cambiarClave(User $actor, User $usuario): bool
    {
        return $actor->is($usuario) && $actor->habilitado();
    }

    public function administrar(User $actor): bool
    {
        return $actor->habilitado() && $actor->rol->codigo === 'administrador';
    }
}
