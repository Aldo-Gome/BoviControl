<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function administrar(User $actor): bool
    {
        return $actor->habilitado() && $actor->rol->codigo === 'administrador';
    }
}
