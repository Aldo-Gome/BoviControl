<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CambiarClaveRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', UsuarioRequest::limiteBcrypt()],
            'password' => [...UsuarioRequest::claveNueva(), 'different:current_password'],
        ];
    }
}
