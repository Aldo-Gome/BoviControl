<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function validationData(): array
    {
        // Las credenciales solo se admiten en el cuerpo del POST.
        return $this->getInputSource()->all();
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['bail', 'required', 'string', UsuarioRequest::limiteBcrypt()],
        ];
    }
}
