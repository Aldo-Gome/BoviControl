<?php

namespace App\Http\Resources;

use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PagoFacturaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'id', 'factura_id', 'metodo_pago_id', 'tipo', 'referencia', 'motivo', 'reversa_de_id',
        ]) + [
            'monto' => (string) BigDecimal::of((string) $this->monto)->toScale(2),
            'fecha' => CarbonImmutable::parse($this->fecha, 'UTC')->toISOString(),
            'metodo' => $this->whenLoaded('metodo', fn () => $this->metodo?->only(['id', 'codigo', 'nombre'])),
        ];
    }
}
