<?php

namespace App\Services;

use App\Enums\CatalogoHato;
use App\Models\Animal;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Hato
{
    public function __construct(private Auditoria $auditoria) {}

    public function crearCatalogo(User $actor, CatalogoHato $tipo, array $datos): void
    {
        DB::transaction(function () use ($actor, $tipo, $datos) {
            $this->autorizar($actor, 'catalogos');
            $datos = Arr::only($datos, $tipo === CatalogoHato::Categoria
                ? ['nombre', 'sexo_aplicable', 'edad_minima_meses', 'edad_maxima_meses']
                : ['nombre']);
            try {
                $id = DB::table($tipo->value)->insertGetId($datos + ['created_by' => $actor->id]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['nombre' => 'El nombre ya existe en este catálogo.']);
            }
            $this->auditoria->registrar('HATO', 'CREAR', $actor, $tipo->value, $id, null, $datos);
        });
    }

    public function cambiarEstado(User $actor, CatalogoHato $tipo, int $id, bool $estado): void
    {
        DB::transaction(function () use ($actor, $tipo, $id, $estado) {
            $this->autorizar($actor, 'catalogos');
            $registro = DB::table($tipo->value)->where('id', $id);
            $actual = $registro->lockForUpdate()->firstOrFail();
            if ((bool) $actual->estado === $estado) {
                return;
            }
            $registro->update(['estado' => $estado, 'updated_by' => $actor->id, 'updated_at' => now()]);
            $this->auditoria->registrar('HATO', $estado ? 'ACTIVAR' : 'DESACTIVAR', $actor, $tipo->value, $id,
                ['estado' => ! $estado], ['estado' => $estado]);
        });
    }

    public function registrar(User $actor, array $datos): void
    {
        DB::transaction(function () use ($actor, $datos) {
            $this->autorizar($actor, 'registrar');
            $datos = Arr::only($datos, [
                'arete', 'alias', 'raza_id', 'categoria_animal_id', 'proposito_productivo_id',
                'sexo', 'fecha_nacimiento', 'peso_inicial_kg', 'madre_id', 'padre_id',
            ]);
            foreach (CatalogoHato::cases() as $tipo) {
                $opcion = DB::table($tipo->value)->where('id', $datos[$tipo->campo()])
                    ->where('estado', 1)->sharedLock()->first();
                if (! $opcion) {
                    throw ValidationException::withMessages([$tipo->campo() => $tipo->titulo().' sin disponibilidad. Selecciona una opción activa.']);
                }
                if ($tipo === CatalogoHato::Categoria) {
                    $this->validarCategoria($opcion, $datos);
                }
            }

            $this->validarProgenitores($datos);
            try {
                $id = DB::table('animales')->insertGetId($datos + ['created_by' => $actor->id]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['arete' => 'El arete ya está registrado.']);
            }
            $this->auditoria->registrar('HATO', 'REGISTRAR', $actor, 'animales', $id, null, $datos);
        }, 3);
    }

    private function autorizar(User $actor, string $permiso): void
    {
        $actual = User::sharedLock()->findOrFail($actor->id);
        Gate::forUser($actual)->authorize($permiso, Animal::class);
    }

    private function validarCategoria(object $categoria, array $datos): void
    {
        if (! in_array($categoria->sexo_aplicable, ['AMBOS', $datos['sexo']], true)) {
            throw ValidationException::withMessages(['categoria_animal_id' => 'La categoría no corresponde al sexo del animal.']);
        }
        if (empty($datos['fecha_nacimiento'])) {
            return;
        }

        $hoy = now('America/Tegucigalpa')->startOfDay();
        $edad = $hoy->diff(new \DateTimeImmutable($datos['fecha_nacimiento'], $hoy->timezone));
        $meses = $edad->y * 12 + $edad->m;
        if ($meses < $categoria->edad_minima_meses ||
            ($categoria->edad_maxima_meses !== null && $meses >= $categoria->edad_maxima_meses)) {
            throw ValidationException::withMessages(['categoria_animal_id' => "La categoría no corresponde a la edad actual ($meses meses cumplidos)."]);
        }
    }

    private function validarProgenitores(array $datos): void
    {
        // Solo se admiten altas. Cada vínculo apunta a un animal que ya existía antes de insertar la cría.
        $ids = array_filter([$datos['madre_id'] ?? null, $datos['padre_id'] ?? null]);
        if (! $ids) {
            return;
        }
        $padres = Animal::whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach (['madre_id' => 'H', 'padre_id' => 'M'] as $campo => $sexo) {
            if (empty($datos[$campo])) {
                continue;
            }
            $padre = $padres->get($datos[$campo]);
            if (! $padre || $padre->sexo !== $sexo) {
                throw ValidationException::withMessages([$campo => 'Selecciona una madre hembra y un padre macho cuando se conozcan.']);
            }
            if ($padre->fecha_nacimiento && ! empty($datos['fecha_nacimiento']) && $padre->fecha_nacimiento >= $datos['fecha_nacimiento']) {
                throw ValidationException::withMessages([$campo => 'Los progenitores deben haber nacido antes que la cría.']);
            }
        }
    }
}
