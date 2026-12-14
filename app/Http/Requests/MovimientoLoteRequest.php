<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MovimientoLoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'lote_id' => ['required', 'integer', 'min:1'],
            'origen_id' => ['nullable', 'integer', 'min:1', 'different:lote_id'],
            'motivo' => ['required_with:origen_id', 'nullable', 'string', 'max:255'],
        ];
    }
}
