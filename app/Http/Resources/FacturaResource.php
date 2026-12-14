<?php

namespace App\Http\Resources;

use App\Services\Facturacion;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FacturaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cartera = app(Facturacion::class)->cartera($this->resource);

        return $this->resource->only([
            'id', 'entrega_semanal_leche_id', 'serie_facturacion_id', 'cliente_id', 'correlativo', 'numero_factura', 'moneda', 'estado',
        ]) + [
            'subtotal' => (string) BigDecimal::of((string) $this->subtotal)->toScale(2),
            'descuento' => (string) BigDecimal::of((string) $this->descuento)->toScale(2),
            'impuesto' => (string) BigDecimal::of((string) $this->impuesto)->toScale(2),
            'total' => (string) BigDecimal::of((string) $this->total)->toScale(2),
            'cobros_netos' => $cartera['cobros_netos'],
            'saldo_pendiente' => $cartera['saldo_pendiente'],
            'estado_pago' => $cartera['estado_pago'],
            'cliente_nombre' => $this->when($this->estado !== 'BORRADOR' && $this->cliente_nombre !== null, $this->cliente_nombre),
            'cliente_documento' => $this->when($this->estado !== 'BORRADOR' && $this->cliente_nombre !== null, $this->cliente_documento),
            'cliente_direccion' => $this->when($this->estado !== 'BORRADOR' && $this->cliente_nombre !== null, $this->cliente_direccion),
            'emitido_at' => $this->when($this->emitido_at !== null, fn () => CarbonImmutable::parse($this->emitido_at, 'UTC')->toISOString()),
            'emitido_by' => $this->when($this->emitido_by !== null, $this->emitido_by),
            'anulado_at' => $this->when($this->anulado_at !== null, fn () => CarbonImmutable::parse($this->anulado_at, 'UTC')->toISOString()),
            'anulado_by' => $this->when($this->anulado_by !== null, $this->anulado_by),
            'motivo_anulacion' => $this->when($this->estado === 'ANULADA', $this->motivo_anulacion),
            'cliente' => $this->whenLoaded('cliente', fn () => $this->cliente?->only(['id', 'nombre', 'identidad', 'rtn'])),
            'serie' => $this->whenLoaded('serie', fn () => $this->serie?->only(['id', 'prefijo'])),
            'pagos' => PagoFacturaResource::collection($this->whenLoaded('pagos')),
            'detalles' => $this->whenLoaded('detalle', fn () => $this->resource->getRelation('detalle')->map(
                fn ($d) => [
                    'id' => $d->id,
                    'producto_id' => $d->producto_id,
                    'producto_codigo' => $d->producto_codigo,
                    'tipo' => $d->tipo,
                    'unidad_medida_id' => $d->unidad_medida_id,
                    'unidad' => $d->unidad_codigo,
                    'animal_id' => $d->animal_id,
                    'arete' => $d->animal_arete,
                    'entrega_leche_id' => $d->entrega_leche_id,
                    'descripcion' => $d->descripcion,
                    'cantidad' => (string) BigDecimal::of((string) $d->cantidad)->toScale(6),
                    'precio_unitario' => (string) BigDecimal::of((string) $d->precio_unitario)->toScale(4),
                    'subtotal' => (string) BigDecimal::of((string) $d->subtotal)->toScale(2),
                    'descuento' => (string) BigDecimal::of((string) $d->descuento)->toScale(2),
                    'tasa_impuesto' => (string) BigDecimal::of((string) $d->tasa_impuesto)->toScale(6),
                    'impuesto' => (string) BigDecimal::of((string) $d->impuesto)->toScale(2),
                    'total' => (string) BigDecimal::of((string) $d->total)->toScale(2),
                    'aplicado' => (bool) $d->aplicado,
                ]
            )),
        ];
    }
}
