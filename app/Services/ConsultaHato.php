<?php

namespace App\Services;

use App\Enums\CatalogoHato;
use App\Models\Animal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ConsultaHato
{
    public const RELACIONES = ['raza', 'categoria', 'proposito', 'madre:id,arete', 'padre:id,arete'];

    public function animales(array $filtros): LengthAwarePaginator
    {
        $consulta = Animal::with(self::RELACIONES);
        if (isset($filtros['buscar'])) {
            $patron = $this->patron($filtros['buscar']);
            $consulta->where(fn ($q) => $q->whereLike('arete', $patron)->orWhereLike('alias', $patron));
        }
        foreach (['estado', 'sexo', 'raza_id', 'categoria_animal_id', 'proposito_productivo_id'] as $campo) {
            if (isset($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }

        return $consulta->orderByDesc('id')->paginate(15)->appends($filtros);
    }

    public function opciones(CatalogoHato $tipo, User $actor): Builder
    {
        return $tipo->consulta()->when(! $actor->can('catalogos', Animal::class), fn ($q) => $q->where('estado', 1));
    }

    public function catalogo(CatalogoHato $tipo, User $actor, array $filtros, string $pagina = 'page'): LengthAwarePaginator
    {
        $consulta = $this->opciones($tipo, $actor);
        if (isset($filtros['buscar'])) {
            $consulta->whereLike('nombre', $this->patron($filtros['buscar']));
        }
        if (isset($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }

        return $consulta->orderBy('nombre')->paginate(15, ['*'], $pagina)->appends($filtros);
    }

    public function progenitores(?Animal $ficha): Collection
    {
        return Animal::withTrashed()
            ->where(fn ($q) => $q->whereNull('deleted_at')->orWhereIn('id', array_filter([$ficha?->madre_id, $ficha?->padre_id])))
            ->when($ficha, fn ($q) => $q->whereKeyNot($ficha->id))
            ->orderBy('arete')->get(['id', 'arete', 'sexo', 'alias'])->groupBy('sexo');
    }

    public function selectores(?Animal $animal = null, bool $incluirInactivas = false): array
    {
        $listas = [];
        foreach (CatalogoHato::cases() as $tipo) {
            $actual = $animal?->getAttribute($tipo->campo());
            $listas[$tipo->value] = $tipo->consulta()
                ->when(! $incluirInactivas, fn ($q) => $q->where('estado', 1)->when($actual, fn ($q) => $q->orWhere('id', $actual)))
                ->orderBy('nombre')->get();
        }

        return $listas;
    }

    private function patron(string $texto): string
    {
        return '%'.addcslashes($texto, '\\%_').'%';
    }
}
