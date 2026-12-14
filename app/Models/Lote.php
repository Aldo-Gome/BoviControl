<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lote extends Model
{
    use SoftDeletes;

    protected $table = 'lotes';

    protected $casts = ['estado' => 'boolean', 'capacidad' => 'integer'];

    public function intervalos(): HasMany
    {
        return $this->hasMany(UbicacionAnimal::class);
    }

    public function ocupantes(): HasMany
    {
        return $this->intervalos()->whereNull('fecha_salida');
    }
}
