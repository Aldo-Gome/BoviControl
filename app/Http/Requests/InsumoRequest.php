<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsumoRequest extends FormRequest
{
    public function rules(): array
    {
        $insumo = $this->route('insumo');
        $codigo = Rule::unique('insumos', 'codigo');
        if ($insumo) {
            $codigo->ignore($insumo);
        }
        $edicion = $insumo ? 'sometimes' : 'required';

        return [
            'codigo' => [$edicion, 'required', 'string', 'max:30', $codigo],
            'nombre' => [$edicion, 'required', 'string', 'max:120'],
            'categoria_insumo_id' => [$edicion, 'required', 'integer', 'min:1'],
            'unidad_medida_id' => [$edicion, 'required', 'integer', 'min:1'],
            'stock_minimo' => ['sometimes', 'required', 'regex:/^\d{1,12}(?:\.\d{1,6})?$/D'],
            'costo_unitario' => ['sometimes', 'required', 'regex:/^\d{1,14}(?:\.\d{1,4})?$/D'],
            'estado' => $insumo ? ['sometimes', 'required', 'boolean'] : ['missing'],
            'stock_actual' => ['missing'],
        ];
    }
}
