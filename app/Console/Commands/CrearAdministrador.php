<?php

namespace App\Console\Commands;

use App\Http\Requests\UsuarioRequest;
use App\Services\Acceso;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CrearAdministrador extends Command
{
    protected $signature = 'bovicontrol:crear-admin';

    protected $description = 'Registrar al primer administrador de la finca';

    public function handle(Acceso $acceso): int
    {
        $datos = [
            'name' => trim((string) $this->ask('Nombre')),
            'username' => strtolower(trim((string) $this->ask('Usuario'))),
            'email' => strtolower(trim((string) $this->ask('Correo'))),
            'password' => $this->secret('Contraseña (mínimo 12 caracteres)', false),
            'password_confirmation' => $this->secret('Repite la contraseña', false),
        ];

        try {
            $acceso->crear(Validator::make($datos, UsuarioRequest::alta())->validate(), null);
        } catch (ValidationException $error) {
            $this->error(collect($error->errors())->flatten()->implode(' '));

            return self::FAILURE;
        }
        $this->info('Administrador creado.');

        return self::SUCCESS;
    }
}
