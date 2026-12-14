<?php

namespace App\Http\Resources;

use App\Services\Bitacoras;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BitacoraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fecha = CarbonImmutable::parse($this->fecha, 'UTC');

        return $this->resource->only(['id', 'estado', 'observacion']) + [
            'fecha' => $fecha->toISOString(),
            'fecha_local' => $fecha->setTimezone(Bitacoras::ZONA)->format('Y-m-d\TH:i:s'),
            'anulado_at' => $this->when($this->estado === 'ANULADA', fn () => CarbonImmutable::parse($this->anulado_at, 'UTC')->toISOString()),
            'anulado_by' => $this->when($this->estado === 'ANULADA', $this->anulado_by),
            'motivo_anulacion' => $this->when($this->estado === 'ANULADA', $this->motivo_anulacion),
            'lote_id' => $this->when(array_key_exists('lote_id', $this->resource->getAttributes()), $this->lote_id),
            'tipo_evento_sanitario_id' => $this->when(array_key_exists('tipo_evento_sanitario_id', $this->resource->getAttributes()), $this->tipo_evento_sanitario_id),
            'detalles' => $this->whenLoaded('detalle', fn () => $this->resource->getRelation('detalle')->map(
                fn ($d) => [
                    'id' => $d->id, 'animal_id' => $d->animal_id, 'arete' => $d->arete, 'insumo_id' => $d->insumo_id,
                    'insumo' => $d->insumo, 'cantidad' => $d->cantidad_stock, 'unidad_medida_id' => $d->unidad_medida_id,
                    'unidad' => $d->unidad, 'proxima_aplicacion' => $d->proxima_aplicacion ?? null, 'observacion' => $d->observacion ?? null,
                ]
            )),
        ];
    }
}
