<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductoRequest extends FormRequest
{
    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'codigo' => [$req, 'string', 'max:30'],
            'nombre' => [$req, 'string', 'max:120'],
            'tipo' => [$req, 'in:LECHE,GANADO'],
            'unidad_medida_id' => [$req, 'integer', 'min:1'],
            'precio' => [$req, 'regex:/^\d{1,14}(?:\.\d{1,4})?$/D', 'numeric', 'gte:0'],
            'estado' => ['sometimes', 'boolean'],
        ];
    }
}
