<?php

namespace App\Enums;

use App\Models\CategoriaAnimal;
use App\Models\PropositoProductivo;
use App\Models\Raza;
use Illuminate\Database\Eloquent\Builder;

enum CatalogoHato: string
{
    case Raza = 'razas';
    case Categoria = 'categorias_animales';
    case Proposito = 'propositos_productivos';

    public function consulta(): Builder
    {
        return match ($this) {
            self::Raza => Raza::query(),
            self::Categoria => CategoriaAnimal::query(),
            self::Proposito => PropositoProductivo::query(),
        };
    }

    public function campos(): array
    {
        return $this === self::Categoria
            ? ['nombre', 'edad_minima_meses', 'edad_maxima_meses', 'sexo_aplicable']
            : ['nombre'];
    }

    public function campo(): string
    {
        return match ($this) {
            self::Raza => 'raza_id',
            self::Categoria => 'categoria_animal_id',
            self::Proposito => 'proposito_productivo_id',
        };
    }

    public function titulo(): string
    {
        return match ($this) {
            self::Raza => 'Raza',
            self::Categoria => 'Categoría',
            self::Proposito => 'Propósito productivo',
        };
    }
}
