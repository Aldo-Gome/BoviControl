<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReversoInventarioRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:500'],
            'clave_operacion' => ['required', 'uuid'],
        ];
    }
}
