<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnimalRequest extends FormRequest
{
    public function rules(): array
    {
        $alta = $this->isMethod('post');
        $presencia = $alta ? 'required' : 'sometimes';
        $id = [$presencia, 'integer', 'min:1'];

        return [
            'arete' => $alta ? ['required', 'string', 'max:40', 'unique:animales,arete'] : ['missing'],
            'alias' => ['nullable', 'string', 'max:80'],
            'raza_id' => $id,
            'categoria_animal_id' => $id,
            'proposito_productivo_id' => $id,
            'sexo' => [$presencia, 'in:H,M'],
            'fecha_nacimiento' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.now('America/Tegucigalpa')->toDateString()],
            'peso_inicial_kg' => ['nullable', 'regex:/^\d{1,12}(\.\d{1,6})?$/D', 'numeric', 'gt:0'],
            'madre_id' => ['nullable', 'integer', 'min:1'],
            'padre_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'arete.unique' => 'El arete ya está registrado y no puede reutilizarse.',
            'arete.required' => 'Indica el arete del animal.',
            'arete.missing' => 'El arete es permanente y no puede editarse.',
            'fecha_nacimiento.*' => 'Indica una fecha de nacimiento válida que no sea futura.',
            'peso_inicial_kg.*' => 'El peso debe ser positivo, con hasta 12 enteros y 6 decimales.',
            'required' => 'Completa el sexo y los tres catálogos del animal.',
            'max' => 'El arete admite 40 caracteres y el alias 80.',
        ];
    }
}
