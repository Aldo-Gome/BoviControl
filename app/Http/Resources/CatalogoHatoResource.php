<?php

namespace App\Http\Resources;

use App\Models\CategoriaAnimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogoHatoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'estado' => (bool) $this->estado,
            $this->mergeWhen($this->resource instanceof CategoriaAnimal, fn () => $this->resource->only([
                'sexo_aplicable', 'edad_minima_meses', 'edad_maxima_meses',
            ])),
        ];
    }
}
