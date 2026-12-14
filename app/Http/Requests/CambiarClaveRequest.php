<?php

namespace App\Http\Requests;

class CambiarClaveRequest extends CredencialesRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', self::limiteBcrypt()],
            'password' => [...self::claveNueva(), 'different:current_password'],
        ];
    }
}
