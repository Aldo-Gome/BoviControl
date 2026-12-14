<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoteRequest extends FormRequest
{
    public function rules(): array
    {
        $lote = $this->route('lote');
        $nombre = Rule::unique('lotes', 'nombre');
        if ($lote) {
            $nombre->ignore($lote);
        }
        $presencia = $lote ? 'sometimes' : 'required';

        return [
            'nombre' => [$presencia, 'required', 'string', 'max:80', $nombre],
            'ubicacion' => ['nullable', 'string', 'max:200'],
            'capacidad' => [$presencia, 'required', 'integer', 'between:1,4294967295'],
            'tipo' => [$presencia, 'required', 'in:POTRERO,CORRAL'],
            'estado' => $lote ? ['sometimes', 'required', 'boolean'] : ['missing'],
        ];
    }
}
