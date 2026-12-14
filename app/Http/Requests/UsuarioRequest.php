<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    public static function alta(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'alpha_dash:ascii', 'max:50', 'unique:users'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => self::claveNueva(),
        ];
    }

    public static function claveNueva(): array
    {
        return ['bail', 'required', 'string', 'min:12', 'confirmed', self::limiteBcrypt()];
    }

    public static function limiteBcrypt(): \Closure
    {
        return static function (string $attribute, string $value, \Closure $fail): void {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('La contraseña debe ocupar como máximo 72 bytes y no contener caracteres nulos.');
            }
        };
    }

    protected function prepareForValidation(): void
    {
        foreach (['username', 'email'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => strtolower(trim($this->input($campo)))]);
            }
        }
    }

    public function rules(): array
    {
        $rol = ['rol_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('estado', 1)]];

        return $rol + ($this->isMethod('post') ? self::alta() : ['estado' => ['required', 'boolean']]);
    }
}
