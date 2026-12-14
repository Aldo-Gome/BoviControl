<?php

namespace App\Http\Resources;

use App\Services\ProduccionLeche;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntregaLecheResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $produccion = BigDecimal::of((string) ($this->produccion_total ?? 0))->toScale(6);
        $aplicados = BigDecimal::of((string) ($this->litros_aplicados_total ?? 0))->toScale(6);

        return $this->resource->only(['id', 'fecha', 'lote_id', 'turno', 'estado']) + [
            'lote' => $this->whenLoaded('lote', fn () => $this->lote?->only(['id', 'nombre'])),
            'corte_local' => app(ProduccionLeche::class)->horaCorte($this->turno),
            'produccion' => (string) $produccion,
            'litros_aplicados' => (string) $aplicados,
            'litros_disponibles' => (string) $produccion->minus($aplicados)->toScale(6),
            'detalles' => $this->whenLoaded('detalle', fn () => $this->resource->getRelation('detalle')->map(
                fn ($d) => [
                    'id' => $d->id,
                    'animal_id' => $d->animal_id,
                    'arete' => $d->arete,
                    'alias' => $d->alias,
                    'litros_producidos' => (string) BigDecimal::of((string) $d->litros_producidos)->toScale(6),
                ]
            )),
        ];
    }
}
