<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CobrarFacturaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'metodo_pago_id' => ['required', 'integer', 'min:1'],
            'monto' => ['required', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/D', 'numeric', 'gt:0'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'clave_operacion' => ['required', 'uuid'],
        ];
    }
}
