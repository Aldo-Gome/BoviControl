<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FacturaBorradorRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'serie_facturacion_id' => ['required', 'integer', 'min:1'],
            'cliente_id' => ['required', 'integer', 'min:1'],
            'detalles' => ['sometimes', 'array', 'list', 'max:200'],
            'detalles.*' => ['array:producto_id,animal_id,entrega_leche_id,descripcion,cantidad,precio_unitario,descuento,tasa_impuesto'],
            'detalles.*.producto_id' => ['required', 'integer', 'min:1'],
            'detalles.*.animal_id' => ['nullable', 'integer', 'min:1'],
            'detalles.*.entrega_leche_id' => ['nullable', 'integer', 'min:1'],
            'detalles.*.descripcion' => ['nullable', 'string', 'max:200'],
            'detalles.*.cantidad' => ['required', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/D', 'numeric', 'gt:0'],
            'detalles.*.precio_unitario' => ['nullable', 'regex:/^\d{1,14}(?:\.\d{1,4})?$/D', 'numeric', 'gte:0'],
            'detalles.*.descuento' => ['nullable', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/D', 'numeric', 'gte:0'],
            'detalles.*.tasa_impuesto' => ['nullable', 'regex:/^(?:0(?:\.\d{1,6})?|1(?:\.0{1,6})?)$/D', 'numeric', 'between:0,1'],
        ];
    }
}
