<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarInsumosRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:120'],
            'categoria_insumo_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'boolean'],
            'bajo_minimo' => ['nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
    }
}
