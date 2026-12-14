<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovimientoInventarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'insumo_id', 'origen', 'sentido', 'cantidad',
            'costo_unitario', 'fecha', 'clave_operacion', 'observacion', 'reversa_de_id']);
    }
}
