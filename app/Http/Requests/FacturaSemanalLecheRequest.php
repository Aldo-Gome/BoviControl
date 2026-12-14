<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FacturaSemanalLecheRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'serie_facturacion_id' => ['required', 'integer', 'min:1'],
            'cliente_id' => ['required', 'integer', 'min:1'],
            'producto_id' => ['required', 'integer', 'min:1'],
            'precio_unitario' => ['nullable', 'regex:/^\d{1,14}(?:\.\d{1,4})?$/D', 'numeric', 'gte:0'],
            'tasa_impuesto' => ['nullable', 'regex:/^(?:0(?:\.\d{1,6})?|1(?:\.0{1,6})?)$/D', 'numeric', 'between:0,1'],
        ];
    }
}
