<?php

namespace App\Policies;

use App\Models\User;

class InsumoPolicy
{
    public function consultar(User $actor): bool
    {
        return $actor->habilitado() && in_array($actor->rol->codigo, ['administrador', 'operador'], true);
    }

    public function administrar(User $actor): bool
    {
        return $actor->habilitado() && $actor->rol->codigo === 'administrador';
    }
}
