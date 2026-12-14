<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnularFacturaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:255'],
            'lote_retorno_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
