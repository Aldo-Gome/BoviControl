<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoteGanadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'nombre', 'estado']) + [
            'animales' => $this->whenLoaded('animales', fn () => $this->animales->map->only(['id', 'arete', 'alias', 'estado', 'sexo'])),
        ];
    }
}
