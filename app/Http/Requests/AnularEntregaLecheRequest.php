<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnularEntregaLecheRequest extends FormRequest
{
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:255']];
    }
}
