<?php

namespace App\Http\Resources;

use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'codigo', 'nombre', 'tipo', 'unidad_medida_id', 'estado']) + [
            'precio' => (string) BigDecimal::of((string) $this->precio)->toScale(4),
            'unidad' => $this->whenLoaded('unidad', fn () => $this->unidad?->only(['id', 'codigo', 'nombre'])),
        ];
    }
}
