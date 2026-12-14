<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use SoftDeletes;

    protected $table = 'clientes';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['estado' => 'boolean'];
}
