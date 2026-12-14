<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoEventoSanitario extends Model
{
    protected $table = 'tipos_eventos_sanitarios';

    protected $casts = ['estado' => 'boolean'];
}
