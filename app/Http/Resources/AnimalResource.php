<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnimalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'id', 'arete', 'alias', 'sexo', 'estado', 'fecha_nacimiento', 'peso_inicial_kg',
            'raza_id', 'categoria_animal_id', 'proposito_productivo_id', 'madre_id', 'padre_id',
        ]) + [
            'raza' => $this->raza->nombre,
            'categoria' => $this->categoria->nombre,
            'proposito' => $this->proposito->nombre,
            'madre' => $this->madre?->arete,
            'padre' => $this->padre?->arete,
        ];
    }
}
