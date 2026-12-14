<?php

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntregaSemanalLecheResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cierre = CarbonImmutable::parse($this->fecha_cierre, config('bovicontrol.zona'));

        return $this->resource->only(['id', 'fecha_cierre', 'litros_entregados', 'observacion']) + [
            'desde' => $cierre->subDays(7)->toDateString(),
            'hasta' => $cierre->subDay()->toDateString(),
            'ordenos' => $this->whenLoaded('ordenos', fn () => $this->ordenos->map(fn ($ordeno) => [
                'id' => $ordeno->id, 'fecha' => $ordeno->fecha, 'turno' => $ordeno->turno, 'litros' => $ordeno->pivot->litros,
            ])),
            'facturas' => $this->whenLoaded('facturas', fn () => $this->facturas->map->only(['id', 'numero_factura', 'estado', 'total'])),
        ];
    }
}
