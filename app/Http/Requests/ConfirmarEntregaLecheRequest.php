<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarEntregaLecheRequest extends FormRequest
{
    public function rules(): array
    {
        return ['clave_confirmacion' => ['required', 'uuid']];
    }
}
