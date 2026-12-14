<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    public const UPDATED_AT = null;

    public function reverso(): HasOne
    {
        return $this->hasOne(self::class, 'reversa_de_id');
    }

    public function admiteReversoManual(): bool
    {
        return in_array($this->origen, ['APERTURA', 'COMPRA', 'AJUSTE'], true);
    }
}
