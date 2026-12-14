<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarLotesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:80'],
            'tipo' => ['nullable', 'in:POTRERO,CORRAL'],
            'estado' => ['nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
    }
}
