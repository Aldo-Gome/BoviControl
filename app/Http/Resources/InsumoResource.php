<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InsumoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'codigo', 'nombre', 'categoria_insumo_id', 'unidad_medida_id',
            'stock_actual', 'stock_minimo', 'costo_unitario', 'estado'])
            + ['categoria' => $this->categoria->nombre, 'unidad' => $this->unidad->codigo, 'baja' => $this->resource->trashed()];
    }
}
