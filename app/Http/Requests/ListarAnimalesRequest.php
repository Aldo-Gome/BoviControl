<?php

namespace App\Http\Requests;

use App\Enums\CatalogoHato;
use Illuminate\Foundation\Http\FormRequest;

class ListarAnimalesRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'buscar' => ['nullable', 'string', 'max:80'],
            'estado' => ['nullable', 'in:ACTIVO,VENDIDO'],
            'sexo' => ['nullable', 'in:H,M'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
        foreach (CatalogoHato::cases() as $tipo) {
            $rules[$tipo->campo()] = ['nullable', 'integer', 'min:1'];
        }

        return $rules;
    }
}
