<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnidadMedidaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'codigo', 'nombre', 'dimension', 'factor_base', 'estado']);
    }
}
