<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EntregaLecheRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'lote_id' => ['nullable', 'required_without:lote_ganado_id', 'prohibits:lote_ganado_id', 'integer', 'min:1'],
            'lote_ganado_id' => ['nullable', 'required_without:lote_id', 'integer', 'min:1'],
            'turno' => ['required', 'in:AM,PM'],
            'detalles' => ['sometimes', 'array', 'list', 'max:200'],
            'detalles.*' => ['array:animal_id,litros_producidos'],
            'detalles.*.animal_id' => ['required', 'integer', 'min:1'],
            'detalles.*.litros_producidos' => ['required', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/D', 'numeric', 'gt:0'],
        ];
    }
}
