<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EntregaSemanalLecheRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fecha_cierre' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-08', 'before_or_equal:9999-12-31'],
            'litros_entregados' => ['required', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/D', 'numeric', 'gt:0'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ];
    }
}
