<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarUsuariosRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:120'],
            'rol' => ['nullable', 'string', 'max:30', 'exists:roles,codigo'],
            'estado' => ['nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ];
    }
}
