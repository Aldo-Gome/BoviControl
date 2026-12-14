<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EntregaSemanalLeche extends Model
{
    protected $table = 'entregas_semanales_leche';

    public function ordenos(): BelongsToMany
    {
        return $this->belongsToMany(EntregaLeche::class, 'entrega_semanal_origenes', 'entrega_semanal_leche_id', 'entrega_leche_id')
            ->withPivot('litros')->orderBy('fecha')->orderBy('entregas_leche.id');
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'entrega_semanal_leche_id');
    }
}
