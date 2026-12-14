<?php

namespace App\Services;

use App\Enums\TipoBitacora;
use App\Models\Animal;
use App\Models\Bitacora;
use App\Models\Insumo;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\TipoEventoSanitario;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Bitacoras
{
    public const ZONA = 'America/Tegucigalpa';

    public function __construct(private Auditoria $auditoria, private Bodega $bodega) {}

    public function listar(TipoBitacora $tipo, array $filtros): LengthAwarePaginator
    {
        $consulta = $tipo->consulta();
        if (isset($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }
        if (isset($filtros['buscar'])) {
            $patron = '%'.addcslashes($filtros['buscar'], '\\%_').'%';
            $consulta->whereLike('observacion', $patron);
        }

        return $consulta->orderByDesc('fecha')->orderByDesc('id')->paginate(15)->appends($filtros);
    }

    public function detalle(TipoBitacora $tipo, Bitacora $bitacora): Collection
    {
        $tabla = $tipo->detalles();
        $magnitud = $tipo === TipoBitacora::Alimentacion ? 'cantidad' : 'dosis';

        return DB::table($tabla)->where($tipo->referencia(), $bitacora->id)
            ->join('animales', 'animales.id', '=', "$tabla.animal_id")
            ->leftJoin('insumos', 'insumos.id', '=', "$tabla.insumo_id")
            ->leftJoin('unidades_medida', 'unidades_medida.id', '=', 'insumos.unidad_medida_id')
            ->orderBy("$tabla.id")->get(["$tabla.*", "$tabla.$magnitud as cantidad_stock", 'animales.arete',
                'insumos.nombre as insumo', 'insumos.unidad_medida_id', 'unidades_medida.codigo as unidad']);
    }

    public function guardar(User $actor, TipoBitacora $tipo, array $datos, ?int $id = null): Bitacora
    {
        return DB::transaction(function () use ($actor, $tipo, $datos, $id) {
            $this->autorizar($actor);
            $bitacora = $id ? $tipo->consulta()->lockForUpdate()->findOrFail($id) : $tipo->consulta()->make();
            $this->exigirBorrador($bitacora);
            $alimentacion = $tipo === TipoBitacora::Alimentacion;
            $campo = $alimentacion ? 'lote_id' : 'tipo_evento_sanitario_id';
            $referencia = $alimentacion ? Lote::query() : TipoEventoSanitario::query();
            if (! $referencia->whereKey($datos[$campo])->where('estado', 1)->sharedLock()->first(['id'])) {
                throw ValidationException::withMessages([$campo => 'Selecciona una opción activa.']);
            }

            $fecha = CarbonImmutable::parse($datos['fecha'], self::ZONA);
            if ($fecha->utc()->year > 9999) {
                throw ValidationException::withMessages(['fecha' => 'La fecha excede el rango admitido en UTC.']);
            }
            $detalles = $this->normalizar($tipo, $datos['detalles'] ?? [], $fecha->toDateString());
            $cabecera = [$campo, 'fecha', 'observacion', 'estado'];
            $antes = $id ? $bitacora->only($cabecera) + ['detalles' => $this->filas($tipo, $bitacora)->get()->all()] : null;
            $bitacora->forceFill([
                $campo => $datos[$campo], 'fecha' => $fecha->utc()->format('Y-m-d H:i:s.u'),
                'observacion' => $datos['observacion'] ?? null, 'estado' => 'BORRADOR',
                $id ? 'updated_by' : 'created_by' => $actor->id,
            ])->save();

            if ($id) {
                // Los detalles de un borrador se reemplazan antes de que exista un asiento.
                $this->filas($tipo, $bitacora)->delete();
            }
            foreach ($detalles as $detalle) {
                DB::table($tipo->detalles())->insert($detalle + [$tipo->referencia() => $bitacora->id]);
            }

            $this->auditoria->registrar(strtoupper($tipo->value), $id ? 'EDITAR_BORRADOR' : 'CREAR_BORRADOR',
                $actor, $tipo->cabecera(), $bitacora->id, $antes, $bitacora->only($cabecera) + ['detalles' => $detalles]);

            return $bitacora;
        }, 3);
    }

    public function confirmar(User $actor, TipoBitacora $tipo, int $id, string $clave): Bitacora
    {
        return DB::transaction(function () use ($actor, $tipo, $id, $clave) {
            $this->autorizar($actor);
            $bitacora = $tipo->consulta()->lockForUpdate()->findOrFail($id);
            $this->exigirBorrador($bitacora);
            $detalles = $this->filas($tipo, $bitacora)->sharedLock()->get();
            if ($detalles->isEmpty()) {
                $this->conflicto('detalles', 'Agrega al menos un detalle antes de confirmar.');
            }

            $this->validarAnimales($tipo, $bitacora, $detalles);
            $consumos = $detalles->filter(fn ($detalle) => $detalle->insumo_id !== null);
            $insumos = Insumo::whereKey($consumos->pluck('insumo_id')->unique()->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $magnitud = $tipo === TipoBitacora::Alimentacion ? 'cantidad' : 'dosis';
            foreach ($consumos->groupBy('insumo_id') as $insumoId => $filas) {
                $insumo = $insumos->get($insumoId);
                if (! $insumo || ! $insumo->estado) {
                    $this->conflicto('detalles', 'Uno de los insumos dejó de estar activo.');
                }
                $total = $filas->reduce(fn (BigDecimal $suma, $fila) => $suma->plus($fila->$magnitud), BigDecimal::zero());
                if ($total->isGreaterThan($insumo->stock_actual)) {
                    $this->conflicto('detalles', "Existencias insuficientes para {$insumo->codigo}.");
                }
            }

            try {
                $bitacora->forceFill(['estado' => 'CONFIRMADA', 'clave_confirmacion' => strtolower($clave), 'updated_by' => $actor->id])->save();
            } catch (UniqueConstraintViolationException) {
                $this->conflicto('clave_confirmacion', 'La clave ya fue utilizada para confirmar otra bitácora de este tipo.');
            }
            foreach ($consumos as $detalle) {
                $this->bodega->registrarConsumo($actor, $insumos->get($detalle->insumo_id), $tipo, $detalle->id, $detalle->$magnitud);
            }

            $this->auditoria->registrar(strtoupper($tipo->value), 'CONFIRMAR', $actor, $tipo->cabecera(), $bitacora->id,
                ['estado' => 'BORRADOR'], ['estado' => 'CONFIRMADA', 'clave_confirmacion' => $bitacora->clave_confirmacion]);

            return $bitacora;
        }, 3);
    }

    public function anular(User $actor, TipoBitacora $tipo, int $id, string $motivo): Bitacora
    {
        return DB::transaction(function () use ($actor, $tipo, $id, $motivo) {
            $this->autorizar($actor, 'administrar');
            $bitacora = $tipo->consulta()->lockForUpdate()->findOrFail($id);
            if ($bitacora->estado !== 'CONFIRMADA') {
                $this->conflicto('estado', 'Solo se puede anular una bitácora confirmada.');
            }

            $detalles = $this->filas($tipo, $bitacora)->sharedLock()->get()->keyBy('id');
            $consumos = $detalles->whereNotNull('insumo_id');
            $insumos = Insumo::withTrashed()->whereKey($consumos->pluck('insumo_id')->unique()->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $salidas = $this->salidasParaAnular($tipo, $detalles);

            $reversos = [];
            foreach ($salidas as $salida) {
                $reversos[] = $this->bodega->restituirConsumo($actor, $insumos->get($salida->insumo_id), $salida, $motivo)->id;
            }

            $cambios = [
                'estado' => 'ANULADA', 'anulado_at' => now('UTC')->format('Y-m-d H:i:s.u'),
                'anulado_by' => $actor->id, 'motivo_anulacion' => $motivo,
            ];
            $bitacora->forceFill($cambios + ['updated_by' => $actor->id])->save();
            $this->auditoria->registrar(strtoupper($tipo->value), 'ANULAR', $actor, $tipo->cabecera(), $bitacora->id,
                ['estado' => 'CONFIRMADA'], $cambios + ['reversos' => $reversos]);

            return $bitacora;
        }, 3);
    }

    private function salidasParaAnular(TipoBitacora $tipo, Collection $detalles): Collection
    {
        $alimentacion = $tipo === TipoBitacora::Alimentacion;
        $campo = $alimentacion ? 'detalle_alimentacion_id' : 'detalle_sanidad_id';
        $magnitud = $alimentacion ? 'cantidad' : 'dosis';
        $salidas = MovimientoInventario::whereIn($campo, $detalles->keys())->orderBy('id')->sharedLock()->get();
        if ($detalles->isEmpty() || $salidas->count() !== $detalles->whereNotNull('insumo_id')->count()) {
            $this->conflicto('detalles', 'El libro no coincide con los consumos de la bitácora.');
        }
        foreach ($salidas as $salida) {
            $detalle = $detalles->get($salida->$campo);
            if ($salida->origen !== strtoupper($tipo->value) || $salida->sentido !== 'SALIDA'
                || $salida->insumo_id !== $detalle->insumo_id || $salida->cantidad !== $detalle->$magnitud) {
                $this->conflicto('detalles', 'El libro no coincide con los consumos de la bitácora.');
            }
        }
        if (MovimientoInventario::whereIn('reversa_de_id', $salidas->modelKeys())->sharedLock()->first(['id'])) {
            $this->conflicto('detalles', 'Alguna salida ya tiene una contrapartida.');
        }

        return $salidas;
    }

    private function normalizar(TipoBitacora $tipo, array $detalles, string $dia): array
    {
        $alimentacion = $tipo === TipoBitacora::Alimentacion;
        $animales = Animal::whereKey(array_unique(array_column($detalles, 'animal_id')))->where('estado', 'ACTIVO')->pluck('id')->flip();
        $insumos = Insumo::whereKey(array_values(array_unique(array_filter(array_column($detalles, 'insumo_id')))))
            ->where('estado', 1)->orderBy('id')->sharedLock()->get()->keyBy('id');
        $filas = [];
        $vistos = [];
        foreach ($detalles as $i => $detalle) {
            if (! $animales->has($detalle['animal_id'])) {
                throw ValidationException::withMessages(["detalles.$i.animal_id" => 'Selecciona un animal activo.']);
            }
            $insumoId = $detalle['insumo_id'] ?? null;
            $cantidad = null;
            if ($insumoId !== null) {
                $insumo = $insumos->get($insumoId);
                if (! $insumo) {
                    throw ValidationException::withMessages(["detalles.$i.insumo_id" => 'Selecciona un insumo activo.']);
                }
                try {
                    $cantidad = (string) $this->bodega->convertirCantidad($insumo, (int) $detalle['unidad_medida_id'], (string) $detalle['cantidad']);
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(collect($error->errors())->mapWithKeys(fn ($mensajes, $campo) => ["detalles.$i.$campo" => $mensajes])->all());
                }
            }
            $fila = ['animal_id' => $detalle['animal_id'], 'insumo_id' => $insumoId];
            if ($alimentacion) {
                $clave = $detalle['animal_id'].':'.$insumoId;
                if (isset($vistos[$clave])) {
                    throw ValidationException::withMessages(["detalles.$i.insumo_id" => 'El animal ya tiene una línea para este insumo.']);
                }
                $vistos[$clave] = true;
                $filas[] = $fila + ['cantidad' => $cantidad];

                continue;
            }

            $proxima = $detalle['proxima_aplicacion'] ?? null;
            if ($proxima !== null && $proxima < $dia) {
                throw ValidationException::withMessages(["detalles.$i.proxima_aplicacion" => 'El seguimiento no puede preceder al día local de atención.']);
            }
            $filas[] = $fila + ['dosis' => $cantidad, 'proxima_aplicacion' => $proxima, 'observacion' => $detalle['observacion'] ?? null];
        }

        return $filas;
    }

    private function validarAnimales(TipoBitacora $tipo, Bitacora $bitacora, Collection $detalles): void
    {
        $ids = $detalles->pluck('animal_id')->unique()->values();
        $activos = Animal::whereKey($ids->all())->where('estado', 'ACTIVO')
            ->orderBy('id')->lockForUpdate()->pluck('id');
        if ($activos->count() !== $ids->count()) {
            $this->conflicto('detalles', 'Uno de los animales dejó de estar activo.');
        }
        if ($tipo === TipoBitacora::Alimentacion) {
            $ubicados = DB::table('historial_lotes')->where('lote_id', $bitacora->lote_id)->whereIn('animal_id', $ids)
                ->where('fecha_ingreso', '<=', $bitacora->fecha)
                ->where(fn ($q) => $q->whereNull('fecha_salida')->orWhere('fecha_salida', '>', $bitacora->fecha))
                ->sharedLock()->pluck('animal_id')->unique();
            if ($ubicados->count() !== $ids->count()) {
                $this->conflicto('detalles', 'Todos los animales deben pertenecer al lote en la fecha y hora de suministro.');
            }
        }
    }

    public function guardarEvento(User $actor, array $datos, ?TipoEventoSanitario $evento = null): TipoEventoSanitario
    {
        return DB::transaction(function () use ($actor, $datos, $evento) {
            $this->autorizar($actor, 'administrar');
            $actual = $evento ? TipoEventoSanitario::lockForUpdate()->findOrFail($evento->id) : new TipoEventoSanitario;
            $campos = ['nombre', 'estado'];
            $antes = $evento ? $actual->only($campos) : null;
            $datos = Arr::only($datos, $campos);
            if (! $datos) {
                throw ValidationException::withMessages(['nombre' => 'Indica los campos que deseas modificar.']);
            }
            try {
                $actual->forceFill($datos + [$evento ? 'updated_by' : 'created_by' => $actor->id])->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['nombre' => 'El nombre ya está registrado.']);
            }
            $actual->refresh();
            $this->auditoria->registrar('SANIDAD', $evento ? 'ACTUALIZAR_EVENTO' : 'CREAR_EVENTO', $actor,
                $actual->getTable(), $actual->id, $antes, $actual->only($campos));

            return $actual;
        }, 3);
    }

    private function filas(TipoBitacora $tipo, Bitacora $bitacora): Builder
    {
        return DB::table($tipo->detalles())->where($tipo->referencia(), $bitacora->id)->orderBy('id');
    }

    private function exigirBorrador(Bitacora $bitacora): void
    {
        if ($bitacora->exists && $bitacora->estado !== 'BORRADOR') {
            $this->conflicto('estado', 'Solo se puede editar o confirmar un borrador.');
        }
    }

    private function autorizar(User $actor, string $permiso = 'operar'): void
    {
        Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize($permiso, Bitacora::class);
    }

    private function conflicto(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->status(409);
    }
}
