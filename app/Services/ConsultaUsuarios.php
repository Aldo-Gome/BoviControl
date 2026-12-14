<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ConsultaUsuarios
{
    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = User::select('id', 'name', 'username', 'email', 'estado', 'rol_id')->with('rol');
        if (isset($filtros['buscar'])) {
            $patron = '%'.addcslashes($filtros['buscar'], '\\%_').'%';
            $consulta->where(fn ($q) => $q->whereLike('username', $patron)
                ->orWhereLike('name', $patron)->orWhereLike('email', $patron));
        }
        if (isset($filtros['rol'])) {
            $consulta->whereHas('rol', fn ($q) => $q->where('codigo', $filtros['rol']));
        }
        if (isset($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }

        return $consulta->orderBy('username')->paginate(15)->appends($filtros);
    }

    public function roles(): Collection
    {
        return Rol::orderBy('codigo')->get();
    }
}
