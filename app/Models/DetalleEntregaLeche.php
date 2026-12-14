<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleEntregaLeche extends Model
{
    protected $table = 'detalles_entregas_leche';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function entrega(): BelongsTo
    {
        return $this->belongsTo(EntregaLeche::class, 'entrega_leche_id');
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }
}
