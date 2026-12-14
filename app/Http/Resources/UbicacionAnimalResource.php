<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UbicacionAnimalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'animal_id', 'lote_id', 'fecha_ingreso', 'fecha_salida', 'motivo_salida'])
            + ['lote' => $this->lote->nombre];
    }
}
