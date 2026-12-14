<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Animal extends Model
{
    use SoftDeletes;

    protected $table = 'animales';

    public function ubicaciones(): HasMany
    {
        return $this->hasMany(UbicacionAnimal::class);
    }

    public function raza(): BelongsTo
    {
        return $this->belongsTo(Raza::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaAnimal::class, 'categoria_animal_id');
    }

    public function proposito(): BelongsTo
    {
        return $this->belongsTo(PropositoProductivo::class, 'proposito_productivo_id');
    }

    public function madre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'madre_id')->withTrashed();
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'padre_id')->withTrashed();
    }
}
