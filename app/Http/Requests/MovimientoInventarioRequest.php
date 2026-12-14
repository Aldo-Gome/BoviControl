<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MovimientoInventarioRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'origen' => ['required', 'in:APERTURA,COMPRA,AJUSTE'],
            'sentido' => ['required_if:origen,AJUSTE', 'prohibited_unless:origen,AJUSTE', 'nullable', 'in:ENTRADA,SALIDA'],
            'cantidad' => ['required', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/D', 'numeric', 'gt:0'],
            'unidad_medida_id' => ['required', 'integer', 'min:1'],
            'clave_operacion' => ['required', 'uuid'],
            'observacion' => ['required_if:origen,AJUSTE', 'nullable', 'string', 'max:500'],
        ];
    }
}
