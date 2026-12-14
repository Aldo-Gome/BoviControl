<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UsuarioRequest extends CredencialesRequest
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

    protected function prepareForValidation(): void
    {
        foreach (['username', 'email'] as $campo) {
            $valor = $this->getInputSource()->all()[$campo] ?? null;
            if (is_string($valor)) {
                $this->merge([$campo => strtolower(trim($valor))]);
            }
        }
    }

    public function rules(): array
    {
        $rol = ['integer', Rule::exists('roles', 'id')->where('estado', 1)];
        if ($this->isMethod('post')) {
            return self::alta() + ['rol_id' => ['required', ...$rol]];
        }

        return [
            'rol_id' => ['required_without:estado', ...$rol],
            'estado' => ['required_without:rol_id', 'boolean'],
            'password' => ['prohibited'],
        ];
    }
}
