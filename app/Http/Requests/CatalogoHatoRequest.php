<?php

namespace App\Http\Requests;

use App\Enums\CatalogoHato;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogoHatoRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->isMethod('patch')) {
            return ['estado' => ['required', 'boolean']];
        }

        $tipo = $this->route('tipo');
        $rules = ['nombre' => ['required', 'string', 'max:80', Rule::unique($tipo->value)]];
        if ($tipo === CatalogoHato::Categoria) {
            $rules += [
                'sexo_aplicable' => ['required', 'in:H,M,AMBOS'],
                'edad_minima_meses' => ['required', 'integer', 'between:0,65535'],
                'edad_maxima_meses' => ['nullable', 'integer', 'between:1,65535', 'gt:edad_minima_meses'],
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ese nombre ya está registrado. Revisa también las opciones inactivas.',
            'edad_maxima_meses.gt' => 'La edad máxima debe ser mayor que la mínima.',
            'required' => 'Completa los campos obligatorios del catálogo.',
            'between' => 'Revisa los límites de edad en meses.',
        ];
    }
}
