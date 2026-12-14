<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SerieFacturacion extends Model
{
    protected $table = 'series_facturacion';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['estado' => 'boolean', 'correlativo_actual' => 'integer'];
}
