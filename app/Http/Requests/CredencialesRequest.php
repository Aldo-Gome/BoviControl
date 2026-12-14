<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class CredencialesRequest extends FormRequest
{
    // Evitar que las credenciales se tomen de la URL.
    public function validationData(): array
    {
        return $this->getInputSource()->all();
    }

    protected static function claveNueva(): array
    {
        return ['bail', 'required', 'string', 'min:12', 'confirmed', self::limiteBcrypt()];
    }

    protected static function limiteBcrypt(): \Closure
    {
        return static function (string $attribute, string $value, \Closure $fail): void {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('La contraseña debe ocupar como máximo 72 bytes y no contener caracteres nulos.');
            }
        };
    }
}
