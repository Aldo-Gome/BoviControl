<?php

namespace App\Http\Requests;

use App\Enums\TipoBitacora;
use Illuminate\Foundation\Http\FormRequest;

class BitacoraRequest extends FormRequest
{
    public function rules(): array
    {
        $alimentacion = $this->route('tipo') === TipoBitacora::Alimentacion;
        $reglas = [
            'fecha' => ['required', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s', 'after_or_equal:1000-01-01'],
            'observacion' => ['nullable', 'string', 'max:500'],
            'detalles' => ['sometimes', 'array', 'list', 'max:100'],
            'detalles.*' => [$alimentacion
                ? 'array:animal_id,insumo_id,cantidad,unidad_medida_id'
                : 'array:animal_id,insumo_id,cantidad,unidad_medida_id,proxima_aplicacion,observacion'],
            'detalles.*.animal_id' => ['required', 'integer', 'min:1'],
            'detalles.*.insumo_id' => [$alimentacion ? 'required' : 'required_with:detalles.*.unidad_medida_id,detalles.*.cantidad', 'nullable', 'integer', 'min:1'],
            'detalles.*.unidad_medida_id' => [$alimentacion ? 'required' : 'required_with:detalles.*.insumo_id,detalles.*.cantidad', 'nullable', 'integer', 'min:1'],
            'detalles.*.cantidad' => [$alimentacion ? 'required' : 'required_with:detalles.*.insumo_id,detalles.*.unidad_medida_id',
                'nullable', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/D', 'numeric', 'gt:0'],
        ];
        if ($alimentacion) {
            $reglas['lote_id'] = ['required', 'integer', 'min:1'];
        } else {
            $reglas['tipo_evento_sanitario_id'] = ['required', 'integer', 'min:1'];
            $reglas['detalles.*.proxima_aplicacion'] = ['nullable', 'date_format:Y-m-d', 'before_or_equal:9999-12-31'];
            $reglas['detalles.*.observacion'] = ['nullable', 'string', 'max:500'];
        }

        return $reglas;
    }
}
