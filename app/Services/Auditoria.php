<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Auditoria
{
    public function registrar(string $modulo, string $accion, ?User $actor, ?string $tabla, ?int $registro, ?array $antes, ?array $despues): void
    {
        $grupos = request()->route()?->middleware() ?? [];
        $origen = match (true) {
            in_array('api', $grupos, true) => 'API',
            in_array('web', $grupos, true) => 'WEB',
            default => 'SISTEMA',
        };
        if (! request()->attributes->has('operacion_id')) {
            request()->attributes->set('operacion_id', (string) Str::uuid());
        }
        DB::table('auditorias')->insert([
            'user_id' => $actor?->id,
            'modulo' => $modulo,
            'tabla' => $tabla,
            'registro_id' => $registro,
            'accion' => $accion,
            'valores_anteriores' => $antes ? json_encode($antes, JSON_THROW_ON_ERROR) : null,
            'valores_nuevos' => $despues ? json_encode($despues, JSON_THROW_ON_ERROR) : null,
            'direccion_ip' => $origen === 'SISTEMA' ? null : request()->ip(),
            'origen' => $origen,
            'operacion_id' => request()->attributes->get('operacion_id'),
        ]);
    }
}
