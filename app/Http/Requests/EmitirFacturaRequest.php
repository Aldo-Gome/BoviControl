<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmitirFacturaRequest extends FormRequest
{
    public function rules(): array
    {
        return ['clave_emision' => ['required', 'uuid']];
    }
}
