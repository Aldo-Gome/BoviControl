<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarEntregasLecheRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'lote_id' => ['nullable', 'integer', 'min:1'],
            'lote_ganado_id' => ['nullable', 'integer', 'min:1'],
            'turno' => ['nullable', 'in:AM,PM'],
            'estado' => ['nullable', 'in:BORRADOR,CONFIRMADA,ANULADA'],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
    }
}
