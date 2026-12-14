<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SerieFacturacionRequest extends FormRequest
{
    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'prefijo' => [$req, 'string', 'max:16'],
            'estado' => ['sometimes', 'boolean'],
        ];
    }
}
