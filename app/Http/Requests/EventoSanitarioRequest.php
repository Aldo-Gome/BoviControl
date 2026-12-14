<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventoSanitarioRequest extends FormRequest
{
    public function rules(): array
    {
        $evento = $this->route('evento');
        $nombre = Rule::unique('tipos_eventos_sanitarios', 'nombre');
        if ($evento) {
            $nombre->ignore($evento);
        }

        return [
            'nombre' => [$evento ? 'sometimes' : 'required', 'required', 'string', 'max:80', $nombre],
            'estado' => $evento ? ['sometimes', 'required', 'boolean'] : ['missing'],
        ];
    }
}
