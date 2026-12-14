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
    private const CAMPOS = [
        'alias', 'raza_id', 'categoria_animal_id', 'proposito_productivo_id',
        'sexo', 'fecha_nacimiento', 'peso_inicial_kg', 'madre_id', 'padre_id',
    ];

    public function __construct(private Auditoria $auditoria, private Genealogia $genealogia) {}

    public function registrar(User $actor, array $datos): Animal
    {
        return $this->guardar($actor, $datos, null);
    }

    public function actualizar(User $actor, Animal $animal, array $datos): Animal
    {
        return $this->guardar($actor, $datos, $animal->id);
    }

    private function guardar(User $actor, array $datos, ?int $id): Animal
    {
        return DB::transaction(function () use ($actor, $datos, $id) {
            $this->autorizar($actor, $id ? 'corregir' : 'registrar');
            $animal = $id ? $this->activo($id) : new Animal;
            $campos = $id ? self::CAMPOS : [...self::CAMPOS, 'arete'];
            $cambios = Arr::only($datos, $campos);
            if (! $cambios) {
                throw ValidationException::withMessages(['animal' => 'Indica los datos que deseas modificar.']);
            }

            $antes = $id ? $animal->only($campos) : null;
            $animal->forceFill($cambios);
            if ($id && ! $animal->isDirty()) {
                return $animal;
            }
            foreach (CatalogoHato::cases() as $tipo) {
                $campo = $tipo->campo();
                if (! $animal->isDirty($campo)
                    && ! ($tipo === CatalogoHato::Categoria && $animal->isDirty(['sexo', 'fecha_nacimiento']))) {
                    continue;
                }
                $opcion = $tipo->consulta()->whereKey($animal->$campo)->where('estado', 1)->sharedLock()->first();
                if (! $opcion) {
                    throw ValidationException::withMessages([$campo => $tipo->titulo().' sin disponibilidad. Selecciona una opción activa.']);
                }
                if ($tipo === CatalogoHato::Categoria) {
                    $this->validarCategoria($opcion, $animal->getAttributes());
                }
            }

            $this->genealogia->validar($animal);
            $animal->setAttribute($id ? 'updated_by' : 'created_by', $actor->id);
            try {
                $animal->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['arete' => 'El arete ya está registrado.']);
            }
            $animal->refresh();
            $this->auditoria->registrar('HATO', $id ? 'ACTUALIZAR' : 'REGISTRAR', $actor, 'animales',
                $animal->id, $antes, $animal->only($campos));

            return $animal;
        }, 3);
    }

    private function activo(int $id): Animal
    {
        $animal = Animal::lockForUpdate()->findOrFail($id);
        if ($animal->estado !== 'ACTIVO') {
            throw ValidationException::withMessages(['estado' => 'Solo se puede modificar un animal activo.'])->status(409);
        }

        return $animal;
    }

    public function baja(User $actor, Animal $animal, string $motivo): void
    {
        DB::transaction(function () use ($actor, $animal, $motivo) {
            $this->autorizar($actor, 'baja');
            $actual = $this->activo($animal->id);
            // El animal ya está bloqueado. La lectura compartida permite contar ocupación hasta que se bloquee el lote.
            $intervalo = DB::table('historial_lotes')->where('animal_abierto_id', $actual->id)->sharedLock()->first();
            if ($intervalo) {
                DB::table('lotes')->where('id', $intervalo->lote_id)->lockForUpdate()->firstOrFail();
            }
            $fecha = now('UTC')->format('Y-m-d H:i:s.u');
            if ($intervalo) {
                if ($fecha < $intervalo->fecha_ingreso) {
                    throw ValidationException::withMessages(['motivo' => 'La ubicación tiene una fecha de ingreso futura.'])->status(409);
                }
                DB::table('historial_lotes')->where('id', $intervalo->id)->update([
                    'fecha_salida' => $fecha, 'motivo_salida' => $motivo, 'updated_by' => $actor->id, 'updated_at' => $fecha,
                ]);
                $this->auditoria->registrar('HATO', 'CERRAR_UBICACION', $actor, 'historial_lotes', $intervalo->id,
                    ['fecha_salida' => null], ['fecha_salida' => $fecha, 'motivo_salida' => $motivo]);
            }
            DB::table('animales')->where('id', $actual->id)->update([
                'estado' => 'BAJA', 'deleted_by' => $actor->id, 'deleted_at' => $fecha,
                'updated_by' => $actor->id, 'updated_at' => $fecha,
            ]);
            $this->auditoria->registrar('HATO', 'BAJA', $actor, 'animales', $actual->id,
                ['estado' => 'ACTIVO'], ['estado' => 'BAJA', 'motivo' => $motivo]);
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
        $edad = (new \DateTimeImmutable($datos['fecha_nacimiento'], $hoy->timezone))->diff($hoy);
        $meses = $edad->y * 12 + $edad->m;
        if ($meses < $categoria->edad_minima_meses ||
            ($categoria->edad_maxima_meses !== null && $meses >= $categoria->edad_maxima_meses)) {
            throw ValidationException::withMessages(['categoria_animal_id' => "La categoría no corresponde a la edad actual ($meses meses cumplidos)."]);
        }
    }
}
