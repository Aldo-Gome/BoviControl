<?php

namespace App\Http\Requests;

use App\Enums\CatalogoHato;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogoHatoRequest extends FormRequest
{
    public function rules(): array
    {
        $tipo = $this->route('tipo');
        $alta = $this->isMethod('post');
        $presencia = $alta ? 'required' : 'sometimes';
        $nombre = Rule::unique($tipo->value, 'nombre');
        if (! $alta) {
            $nombre->ignore((int) $this->route('id'));
        }
        $rules = ['nombre' => [$presencia, 'filled', 'string', 'max:80', $nombre]];
        if (! $alta) {
            $rules['estado'] = ['sometimes', 'boolean'];
        }
        if ($tipo === CatalogoHato::Categoria) {
            $rules += [
                'sexo_aplicable' => [$presencia, 'in:H,M,AMBOS'],
                'edad_minima_meses' => [$presencia, 'integer', 'between:0,65535'],
                'edad_maxima_meses' => ['nullable', 'integer', 'between:1,65535'],
            ];
            if ($this->has('edad_minima_meses')) {
                $rules['edad_maxima_meses'][] = 'gt:edad_minima_meses';
            }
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
