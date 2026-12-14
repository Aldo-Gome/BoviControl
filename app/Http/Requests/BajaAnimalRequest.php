<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BajaAnimalRequest extends FormRequest
{
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['motivo.*' => 'Indica un motivo de baja de hasta 255 caracteres.'];
    }
}
