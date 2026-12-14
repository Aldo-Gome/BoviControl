<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EntregaLeche extends Model
{
    protected $table = 'entregas_leche';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class)->withTrashed();
    }

    public function loteGanado(): BelongsTo
    {
        return $this->belongsTo(LoteGanado::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleEntregaLeche::class, 'entrega_leche_id');
    }
}
