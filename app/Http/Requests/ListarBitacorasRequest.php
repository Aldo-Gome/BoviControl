<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarBitacorasRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:80'],
            'estado' => ['nullable', 'in:BORRADOR,CONFIRMADA,ANULADA'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
    }
}
