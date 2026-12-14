<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Lote;
use App\Models\UbicacionAnimal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Lotes
{
    public function __construct(private Auditoria $auditoria) {}

    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = Lote::withCount('ocupantes as ocupacion');
        if (isset($filtros['buscar'])) {
            $patron = '%'.addcslashes($filtros['buscar'], '\\%_').'%';
            $consulta->where(fn (Builder $q) => $q->whereLike('nombre', $patron)->orWhereLike('ubicacion', $patron));
        }
        foreach (['tipo', 'estado'] as $campo) {
            if (isset($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }

        return $consulta->orderBy('nombre')->paginate(15)->appends($filtros);
    }

    public function historial(Animal $animal): LengthAwarePaginator
    {
        return $animal->ubicaciones()->with('lote')->orderByDesc('fecha_ingreso')->orderByDesc('id')->paginate(15);
    }

    public function guardar(User $actor, array $datos, ?Lote $lote = null, bool $baja = false): Lote
    {
        return DB::transaction(function () use ($actor, $datos, $lote, $baja) {
            $this->autorizar($actor, 'administrar');
            $actual = $lote ? Lote::lockForUpdate()->findOrFail($lote->id) : new Lote;
            $campos = ['nombre', 'ubicacion', 'capacidad', 'tipo', 'estado', 'deleted_at'];
            $antes = $actual->exists ? $actual->only($campos) : null;
            if ($datos === [] && ! $baja) {
                throw ValidationException::withMessages(['lote' => 'Indica los campos que deseas modificar.']);
            }
            $actual->forceFill($datos);
            $accion = $actual->exists ? 'ACTUALIZAR' : 'CREAR';
            $ocupacion = $actual->exists ? $this->ocupacionBloqueada($actual) : 0;
            if ($actual->exists && ($baja || $actual->isDirty(['capacidad', 'estado']))) {
                if ($ocupacion > 0 && ($baja || ! $actual->estado)) {
                    $this->conflicto('estado', 'Traslada los animales antes de cerrar el lote.');
                }
                if ($actual->capacidad < $ocupacion) {
                    $this->conflicto('capacidad', 'La capacidad no puede ser menor que la ocupación.');
                }
            }
            if ($baja) {
                $accion = 'BAJA';
                $actual->forceFill(['estado' => false, 'deleted_at' => now('UTC'), 'deleted_by' => $actor->id]);
            }
            if ($actual->isDirty()) {
                $actual->setAttribute($actual->exists ? 'updated_by' : 'created_by', $actor->id);
                try {
                    $actual->save();
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages(['nombre' => 'El nombre de lote ya existe.']);
                }
                $actual->refresh();
                $this->auditoria->registrar('LOTES', $accion, $actor, 'lotes', $actual->id, $antes, $actual->only($campos));
            }

            return $actual->setAttribute('ocupacion', $ocupacion);
        }, 3);
    }

    public function mover(User $actor, Animal $animal, int $destino, ?int $origen, ?string $motivo): UbicacionAnimal
    {
        return DB::transaction(function () use ($actor, $animal, $destino, $origen, $motivo) {
            $this->autorizar($actor, 'operar');
            $animal = Animal::lockForUpdate()->findOrFail($animal->id);
            if ($animal->estado !== 'ACTIVO') {
                $this->conflicto('animal', 'Solo se puede ubicar un animal activo.');
            }

            $ids = $origen === null ? [$destino] : [$origen, $destino];
            $lotes = Lote::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $abierto = UbicacionAnimal::where('animal_abierto_id', $animal->id)->lockForUpdate()->first();
            if ($abierto?->lote_id !== $origen || $origen === $destino) {
                $this->conflicto('origen_id', 'La ubicación de origen cambió o coincide con el destino.');
            }
            $lote = $lotes->get($destino);
            if (! $lote || $lote->trashed() || ! $lote->estado) {
                $this->conflicto('lote_id', 'Selecciona un lote activo.');
            }
            if ($this->ocupacionBloqueada($lote) >= $lote->capacidad) {
                $this->conflicto('lote_id', 'El lote alcanzó su capacidad.');
            }

            $fecha = now('UTC')->format('Y-m-d H:i:s.u');
            $previo = $animal->ubicaciones()->orderByDesc('fecha_ingreso')->orderByDesc('id')->lockForUpdate()->first();
            if ($previo && max($previo->fecha_ingreso, $previo->fecha_salida ?? '') > $fecha) {
                $this->conflicto('animal', 'La fecha del movimiento es anterior al último intervalo.');
            }
            if ($abierto) {
                $cierre = ['fecha_salida' => $fecha, 'motivo_salida' => $motivo];
                $abierto->forceFill($cierre + ['updated_by' => $actor->id])->save();
                $this->auditoria->registrar('LOTES', 'CERRAR_UBICACION', $actor, 'historial_lotes', $abierto->id,
                    ['fecha_salida' => null], $cierre);
            }

            $nuevo = new UbicacionAnimal;
            $datos = ['animal_id' => $animal->id, 'lote_id' => $destino, 'fecha_ingreso' => $fecha];
            $nuevo->forceFill($datos + ['created_by' => $actor->id])->save();
            $this->auditoria->registrar('LOTES', $abierto ? 'TRASLADAR' : 'INGRESAR', $actor, 'historial_lotes', $nuevo->id,
                $abierto ? ['lote_id' => $origen] : null, $datos);

            return $nuevo->load('lote');
        }, 3);
    }

    private function ocupacionBloqueada(Lote $lote): int
    {
        // Lectura actual de InnoDB, incluso si ya existe una instantánea en la transacción.
        return $lote->ocupantes()->sharedLock()->get(['id'])->count();
    }

    private function autorizar(User $actor, string $permiso): void
    {
        Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize($permiso, Lote::class);
    }

    private function conflicto(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->status(409);
    }
}
