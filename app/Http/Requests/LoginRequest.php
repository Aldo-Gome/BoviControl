<?php

namespace App\Http\Requests;

class LoginRequest extends CredencialesRequest
{
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['bail', 'required', 'string', self::limiteBcrypt()],
        ];
    }
}
