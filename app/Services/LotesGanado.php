<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Lote;
use App\Models\LoteGanado;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LotesGanado
{
    public function __construct(private Auditoria $auditoria) {}

    public function guardar(User $actor, array $datos, ?LoteGanado $grupo = null): LoteGanado
    {
        return DB::transaction(function () use ($actor, $datos, $grupo) {
            Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize('administrar', Lote::class);
            $actual = $grupo ? LoteGanado::lockForUpdate()->findOrFail($grupo->id) : new LoteGanado;
            $ids = array_map('intval', $datos['animales'] ?? []);
            sort($ids);
            $activos = Animal::whereKey($ids)->where('estado', 'ACTIVO')->orderBy('id')->sharedLock()->pluck('id')->all();
            if ($activos !== $ids) {
                throw ValidationException::withMessages(['animales' => 'Selecciona únicamente animales activos.']);
            }

            $antes = $grupo ? $actual->only(['nombre', 'estado']) + ['animales' => $actual->animales()->pluck('animales.id')->all()] : null;
            try {
                $actual->forceFill(['nombre' => $datos['nombre'], 'estado' => $datos['estado']])->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['nombre' => 'El nombre del lote ya está registrado.']);
            }
            $actual->animales()->sync($ids);
            $this->auditoria->registrar('LOTES', $grupo ? 'EDITAR_LOTE_GANADO' : 'CREAR_LOTE_GANADO', $actor,
                'lotes_ganado', $actual->id, $antes, $actual->only(['nombre', 'estado']) + ['animales' => $ids]);

            return $actual;
        }, 3);
    }
}
