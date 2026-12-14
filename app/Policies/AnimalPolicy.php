<?php

namespace App\Policies;

use App\Models\User;

class AnimalPolicy
{
    public function registrar(User $actor): bool
    {
        return $actor->habilitado() && in_array($actor->rol->codigo, ['administrador', 'operador'], true);
    }

    public function catalogos(User $actor): bool
    {
        return $actor->habilitado() && $actor->rol->codigo === 'administrador';
    }

    public function corregir(User $actor): bool
    {
        return $actor->habilitado() && $actor->rol->codigo === 'administrador';
    }

    public function baja(User $actor): bool
    {
        return $actor->habilitado() && $actor->rol->codigo === 'administrador';
    }
}
