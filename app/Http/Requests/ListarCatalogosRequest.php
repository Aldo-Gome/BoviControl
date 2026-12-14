<?php

namespace App\Http\Requests;

use App\Enums\CatalogoHato;
use Illuminate\Foundation\Http\FormRequest;

class ListarCatalogosRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'buscar' => ['nullable', 'string', 'max:80'],
            'estado' => ['nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
        if (! $this->route('tipo')) {
            foreach (CatalogoHato::cases() as $tipo) {
                $rules['pagina_'.$tipo->value] = $rules['page'];
            }
        }

        return $rules;
    }
}
