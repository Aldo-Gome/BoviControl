<?php

namespace App\Enums;

enum CatalogoHato: string
{
    case Raza = 'razas';
    case Categoria = 'categorias_animales';
    case Proposito = 'propositos_productivos';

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
