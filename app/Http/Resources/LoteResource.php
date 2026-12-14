<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'nombre', 'ubicacion', 'tipo', 'estado', 'capacidad', 'ocupacion']);
    }
}
