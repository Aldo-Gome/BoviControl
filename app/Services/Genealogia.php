<?php

namespace App\Services;

use App\Models\Animal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class Genealogia
{
    // Se ejecuta dentro de la transacción de Hato con la ficha editada bloqueada.
    public function validar(Animal $animal): void
    {
        $ids = array_filter([$animal->madre_id, $animal->padre_id]);
        $padres = Animal::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach (['madre_id' => 'H', 'padre_id' => 'M'] as $campo => $sexo) {
            if (! $animal->$campo) {
                continue;
            }
            $padre = $padres->get($animal->$campo);
            if (! $padre || $padre->is($animal) || $padre->sexo !== $sexo
                || ($padre->trashed() && $animal->isDirty($campo))) {
                throw ValidationException::withMessages([$campo => 'El progenitor debe existir, tener el sexo correcto y ser distinto del animal.']);
            }
            if ($padre->fecha_nacimiento && $animal->fecha_nacimiento && $padre->fecha_nacimiento >= $animal->fecha_nacimiento) {
                throw ValidationException::withMessages([$campo => 'Los progenitores deben haber nacido antes que la cría.']);
            }
        }

        if (! $animal->exists) {
            return;
        }
        if ($animal->isDirty(['madre_id', 'padre_id'])) {
            $this->descartarCiclo($animal, $padres);
        }
        if ($animal->isDirty(['sexo', 'fecha_nacimiento'])) {
            $crias = Animal::withTrashed()->where(fn ($q) => $q->where('madre_id', $animal->id)
                ->orWhere('padre_id', $animal->id))->orderBy('id')->lockForUpdate()
                ->get(['madre_id', 'padre_id', 'fecha_nacimiento']);
            foreach ($crias as $cria) {
                if (($cria->madre_id === $animal->id ? 'H' : 'M') !== $animal->sexo) {
                    throw ValidationException::withMessages(['sexo' => 'El sexo no es compatible con las crías registradas.']);
                }
                if ($animal->fecha_nacimiento && $cria->fecha_nacimiento && $animal->fecha_nacimiento >= $cria->fecha_nacimiento) {
                    throw ValidationException::withMessages(['fecha_nacimiento' => 'La fecha debe ser anterior al nacimiento de sus crías.']);
                }
            }
        }
    }

    private function descartarCiclo(Animal $animal, Collection $nivel): void
    {
        // Bloquear cada generación hasta el commit impide validar contra vínculos obsoletos.
        $vistos = [];
        while ($nivel->isNotEmpty()) {
            $siguiente = [];
            foreach ($nivel as $ancestro) {
                $vistos[$ancestro->id] = true;
                foreach ([$ancestro->madre_id, $ancestro->padre_id] as $id) {
                    if ($id === $animal->id) {
                        throw ValidationException::withMessages(['progenitores' => 'El cambio crearía un ciclo en la genealogía.']);
                    }
                    if ($id && ! isset($vistos[$id])) {
                        $siguiente[$id] = $id;
                    }
                }
            }
            $nivel = Animal::withTrashed()->whereKey(array_values($siguiente))->orderBy('id')
                ->lockForUpdate()->get(['id', 'madre_id', 'padre_id']);
        }
    }
}
