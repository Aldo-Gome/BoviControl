<?php

namespace App\Services;

use App\Enums\CatalogoHato;
use App\Models\Animal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CatalogosHato
{
    public function __construct(private Auditoria $auditoria) {}

    public function guardar(User $actor, CatalogoHato $tipo, array $datos, ?int $id = null): Model
    {
        return DB::transaction(function () use ($actor, $tipo, $datos, $id) {
            Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize('catalogos', Animal::class);
            $item = $id !== null ? $tipo->consulta()->lockForUpdate()->findOrFail($id) : $tipo->consulta()->make();
            $campos = [...$tipo->campos(), 'estado'];
            $cambios = Arr::only($datos, $item->exists ? $campos : $tipo->campos());
            if (! $cambios) {
                throw ValidationException::withMessages(['catalogo' => 'Indica los datos que deseas modificar.']);
            }
            $antes = $item->exists ? $item->only($campos) : null;
            $item->forceFill($cambios);
            if ($item->exists && ! $item->isDirty()) {
                return $item;
            }

            if ($tipo === CatalogoHato::Categoria) {
                if ($item->edad_maxima_meses !== null && $item->edad_maxima_meses <= $item->edad_minima_meses) {
                    throw ValidationException::withMessages(['edad_maxima_meses' => 'La edad máxima debe ser mayor que la mínima.']);
                }
                if ($antes && $this->restringeCategoria($antes, $item)
                    && Animal::withTrashed()->where('categoria_animal_id', $id)->sharedLock()->first(['id'])) {
                    throw ValidationException::withMessages(['categoria' => 'Esta categoría ya tiene animales. Crea otra para restringir sus criterios.'])->status(409);
                }
            }
            $accion = $item->exists ? 'ACTUALIZAR' : 'CREAR';
            if ($item->exists && $item->isDirty('estado')) {
                $accion = $item->estado ? 'ACTIVAR' : 'DESACTIVAR';
            }
            $item->setAttribute($item->exists ? 'updated_by' : 'created_by', $actor->id);
            try {
                $item->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['nombre' => 'El nombre ya existe en este catálogo.']);
            }
            $item->refresh();
            $this->auditoria->registrar('HATO', $accion, $actor, $tipo->value, $item->id, $antes, $item->only($campos));

            return $item;
        }, 3);
    }

    private function restringeCategoria(array $antes, Model $item): bool
    {
        // No excluir clasificaciones anteriores, incluso si el animal ya salió del hato.
        return ($item->isDirty('sexo_aplicable') && $item->sexo_aplicable !== 'AMBOS')
            || $item->edad_minima_meses > $antes['edad_minima_meses']
            || ($item->edad_maxima_meses !== null && ($antes['edad_maxima_meses'] === null
                || $item->edad_maxima_meses < $antes['edad_maxima_meses']));
    }
}
