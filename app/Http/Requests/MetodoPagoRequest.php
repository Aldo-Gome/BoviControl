<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MetodoPagoRequest extends FormRequest
{
    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'codigo' => [$req, 'string', 'max:25'],
            'nombre' => [$req, 'string', 'max:60'],
            'estado' => ['sometimes', 'boolean'],
        ];
    }
}
