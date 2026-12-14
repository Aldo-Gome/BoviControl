<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RevertirPagoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:255'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'clave_operacion' => ['required', 'uuid'],
        ];
    }
}
