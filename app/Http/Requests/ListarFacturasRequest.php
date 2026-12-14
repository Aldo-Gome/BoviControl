<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarFacturasRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:80'],
            'estado' => ['nullable', 'in:BORRADOR,EMITIDA,ANULADA'],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
    }
}
