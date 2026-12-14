<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function cambiarClave(User $actor, User $usuario): bool
    {
        return $actor->is($usuario) && $actor->habilitado();
    }

    public function administrar(User $actor): bool
    {
        return $actor->habilitado() && $actor->rol->codigo === 'administrador';
    }
}
