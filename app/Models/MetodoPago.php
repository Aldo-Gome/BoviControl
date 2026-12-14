<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetodoPago extends Model
{
    protected $table = 'metodos_pago';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['estado' => 'boolean'];
}
