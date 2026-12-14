<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LoteGanado extends Model
{
    protected $table = 'lotes_ganado';

    protected $casts = ['estado' => 'boolean'];

    public function animales(): BelongsToMany
    {
        return $this->belongsToMany(Animal::class, 'lote_ganado_animal');
    }
}
