<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoteGanadoRequest extends FormRequest
{
    public function rules(): array
    {
        $nombre = Rule::unique('lotes_ganado', 'nombre');
        if ($lote = $this->route('grupo')) {
            $nombre->ignore($lote);
        }

        return [
            'nombre' => ['required', 'string', 'max:80', $nombre],
            'estado' => ['required', 'boolean'],
            'animales' => ['sometimes', 'array', 'list'],
            'animales.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
