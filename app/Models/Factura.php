<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Factura extends Model
{
    protected $table = 'facturas';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function serie(): BelongsTo
    {
        return $this->belongsTo(SerieFacturacion::class, 'serie_facturacion_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleFactura::class, 'factura_id');
    }

    public function entregaSemanal(): BelongsTo
    {
        return $this->belongsTo(EntregaSemanalLeche::class, 'entrega_semanal_leche_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoFactura::class, 'factura_id');
    }
}
