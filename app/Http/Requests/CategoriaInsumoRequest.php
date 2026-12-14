<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaInsumoRequest extends FormRequest
{
    public function rules(): array
    {
        $categoria = $this->route('categoria');
        $nombre = Rule::unique('categorias_insumos', 'nombre');
        if ($categoria) {
            $nombre->ignore($categoria);
        }

        return [
            'nombre' => [$categoria ? 'sometimes' : 'required', 'required', 'string', 'max:80', $nombre],
            'estado' => $categoria ? ['sometimes', 'required', 'boolean'] : ['missing'],
        ];
    }
}
