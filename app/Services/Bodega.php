<?php

namespace App\Services;

use App\Enums\TipoBitacora;
use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Models\MovimientoInventario;
use App\Models\UnidadMedida;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\RoundingNecessaryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Bodega
{
    private const CAMPOS = ['codigo', 'nombre', 'categoria_insumo_id', 'unidad_medida_id', 'stock_minimo', 'costo_unitario', 'estado'];

    public function __construct(private Auditoria $auditoria) {}

    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = Insumo::with(['categoria', 'unidad']);
        if (isset($filtros['buscar'])) {
            $patron = '%'.addcslashes($filtros['buscar'], '\\%_').'%';
            $consulta->where(fn ($q) => $q->whereLike('codigo', $patron)->orWhereLike('nombre', $patron));
        }
        foreach (['categoria_insumo_id', 'estado'] as $campo) {
            if (isset($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }
        if ($filtros['bajo_minimo'] ?? false) {
            $consulta->whereColumn('stock_actual', '<', 'stock_minimo');
        }

        return $consulta->orderBy('nombre')->orderBy('id')->paginate(15)->appends($filtros);
    }

    public function libro(Insumo $insumo): LengthAwarePaginator
    {
        return $insumo->movimientos()->with('reverso:id,reversa_de_id')->orderByDesc('fecha')->orderByDesc('id')->paginate(15);
    }

    public function guardarCategoria(User $actor, array $datos, ?CategoriaInsumo $categoria = null): CategoriaInsumo
    {
        return DB::transaction(function () use ($actor, $datos, $categoria) {
            $this->autorizar($actor);
            $actual = $categoria ? CategoriaInsumo::lockForUpdate()->findOrFail($categoria->id) : new CategoriaInsumo;
            $campos = ['nombre', 'estado'];
            $antes = $actual->exists ? $actual->only($campos) : null;
            $this->guardar($actual, $datos, $actor, 'nombre');
            $this->auditoria->registrar('BODEGA', $antes ? 'ACTUALIZAR' : 'CREAR', $actor,
                'categorias_insumos', $actual->id, $antes, $actual->only($campos));

            return $actual;
        }, 3);
    }

    public function guardarInsumo(User $actor, array $datos, ?Insumo $insumo = null, bool $baja = false): Insumo
    {
        return DB::transaction(function () use ($actor, $datos, $insumo, $baja) {
            $this->autorizar($actor);
            $actual = $insumo ? Insumo::lockForUpdate()->findOrFail($insumo->id) : new Insumo;
            $campos = [...self::CAMPOS, 'deleted_at'];
            $antes = $actual->exists ? $actual->only($campos) : null;

            if (($baja || (array_key_exists('estado', $datos) && ! $datos['estado']))
                && BigDecimal::of($actual->stock_actual ?? '0')->isPositive()) {
                $this->conflicto('estado', 'El insumo aún tiene existencias.');
            }
            if (isset($datos['categoria_insumo_id']) && (int) $datos['categoria_insumo_id'] !== $actual->categoria_insumo_id
                && ! CategoriaInsumo::whereKey($datos['categoria_insumo_id'])->where('estado', 1)->sharedLock()->first()) {
                throw ValidationException::withMessages(['categoria_insumo_id' => 'Selecciona una categoría activa.']);
            }
            if ($baja) {
                $datos = ['estado' => false, 'deleted_at' => now('UTC'), 'deleted_by' => $actor->id];
            } else {
                $this->validarUnidad($actual, $datos);
            }

            $this->guardar($actual, $datos, $actor, 'codigo');
            $this->auditoria->registrar('BODEGA', $baja ? 'BAJA' : ($antes ? 'ACTUALIZAR' : 'CREAR'), $actor,
                'insumos', $actual->id, $antes, $actual->only($campos));

            return $actual->load(['categoria', 'unidad']);
        }, 3);
    }

    private function validarUnidad(Insumo $insumo, array $datos): void
    {
        $id = (int) ($datos['unidad_medida_id'] ?? $insumo->unidad_medida_id);
        $cambio = $id !== $insumo->unidad_medida_id;
        if ($insumo->exists && $cambio && $this->unidadEnUso($insumo, bloquear: true)) {
            $this->conflicto('unidad_medida_id', 'La unidad de stock queda fija desde el primer movimiento o detalle de bitácora.');
        }
        $unidad = UnidadMedida::whereKey($id)->when($cambio, fn ($q) => $q->where('estado', 1))->sharedLock()->first();
        if (! $unidad) {
            throw ValidationException::withMessages(['unidad_medida_id' => 'Selecciona una unidad activa.']);
        }
        if ($unidad->dimension === 'CONTEO') {
            $this->entero(BigDecimal::of($datos['stock_minimo'] ?? $insumo->stock_minimo ?? '0'), 'stock_minimo');
        }
    }

    public function unidadEnUso(Insumo $insumo, bool $bloquear = false): bool
    {
        foreach (['movimientos_inventario', 'detalles_alimentacion', 'detalles_sanidad'] as $tabla) {
            $consulta = DB::table($tabla)->where('insumo_id', $insumo->id);
            if ($bloquear ? $consulta->sharedLock()->first(['id']) : $consulta->exists()) {
                return true;
            }
        }

        return false;
    }

    public function registrar(User $actor, Insumo $insumo, array $datos): MovimientoInventario
    {
        return DB::transaction(function () use ($actor, $insumo, $datos) {
            $this->autorizar($actor);
            $actual = $this->bloquearInsumoActivo($insumo);
            if ($datos['origen'] === 'APERTURA' && $actual->movimientos()->sharedLock()->first(['id'])) {
                $this->conflicto('origen', 'La apertura solo se permite como primer asiento.');
            }

            $cantidad = $this->convertirCantidad($actual, (int) $datos['unidad_medida_id'], (string) $datos['cantidad']);

            return $this->asentar($actor, $actual, [
                'sentido' => $datos['sentido'] ?? 'ENTRADA', 'cantidad' => (string) $cantidad,
                'costo_unitario' => $actual->costo_unitario, 'origen' => $datos['origen'],
                'clave_operacion' => $datos['clave_operacion'], 'observacion' => $datos['observacion'] ?? null,
            ], [
                'cantidad_recibida' => (string) $datos['cantidad'], 'unidad_recibida_id' => (int) $datos['unidad_medida_id'],
            ]);
        }, 3);
    }

    public function revertir(User $actor, Insumo $insumo, int $movimiento, array $datos): MovimientoInventario
    {
        return DB::transaction(function () use ($actor, $insumo, $movimiento, $datos) {
            $this->autorizar($actor);
            $actual = $this->bloquearInsumoActivo($insumo);
            $original = $actual->movimientos()->sharedLock()->findOrFail($movimiento);
            if (! $original->admiteReversoManual()) {
                $this->conflicto('movimiento', 'Solo se pueden revertir aperturas, compras y ajustes desde bodega.');
            }
            if ($original->reverso()->sharedLock()->first(['id'])) {
                $this->conflicto('movimiento', 'El asiento ya tiene un reverso.');
            }

            return $this->contrapartida($actor, $actual, $original, $datos['motivo'], $datos['clave_operacion']);
        }, 3);
    }

    // La anulación bloquea el insumo y valida el vínculo con su bitácora antes de restituirlo.
    public function restituirConsumo(User $actor, Insumo $insumo, MovimientoInventario $salida, string $motivo): MovimientoInventario
    {
        if (! $insumo->estado || $insumo->trashed()) {
            $antes = $insumo->only(['estado', 'deleted_at', 'deleted_by']);
            $insumo->forceFill(['estado' => true, 'deleted_at' => null, 'deleted_by' => null, 'updated_by' => $actor->id])->save();
            $this->auditoria->registrar('BODEGA', 'REACTIVAR_POR_RESTITUCION', $actor, 'insumos',
                $insumo->id, $antes, $insumo->only(['estado', 'deleted_at', 'deleted_by']) + ['reversa_de_id' => $salida->id]);
        }

        return $this->contrapartida($actor, $insumo, $salida, $motivo, (string) Str::uuid());
    }

    private function contrapartida(User $actor, Insumo $insumo, MovimientoInventario $original, string $motivo, string $clave): MovimientoInventario
    {
        return $this->asentar($actor, $insumo, [
            'sentido' => $original->sentido === 'ENTRADA' ? 'SALIDA' : 'ENTRADA',
            'cantidad' => $original->cantidad, 'costo_unitario' => $original->costo_unitario,
            'origen' => 'REVERSO', 'reversa_de_id' => $original->id,
            'clave_operacion' => $clave, 'observacion' => $motivo,
        ]);
    }

    private function bloquearInsumoActivo(Insumo $insumo): Insumo
    {
        $actual = Insumo::lockForUpdate()->findOrFail($insumo->id);
        if (! $actual->estado) {
            $this->conflicto('insumo', 'El insumo está inactivo.');
        }

        return $actual;
    }

    private function asentar(User $actor, Insumo $insumo, array $datos, array $contexto = []): MovimientoInventario
    {
        $cantidad = BigDecimal::of($datos['cantidad']);
        $anterior = BigDecimal::of($insumo->stock_actual);
        $saldo = $datos['sentido'] === 'ENTRADA' ? $anterior->plus($cantidad) : $anterior->minus($cantidad);
        if ($saldo->isNegative() || $saldo->isGreaterThan('999999999999.999999')) {
            $this->conflicto('cantidad', 'La cantidad dejaría un saldo negativo o fuera del rango permitido.');
        }

        $movimiento = new MovimientoInventario;
        $datos['clave_operacion'] = strtolower($datos['clave_operacion']);
        $movimiento->forceFill($datos + [
            'insumo_id' => $insumo->id, 'fecha' => now('UTC')->format('Y-m-d H:i:s.u'), 'created_by' => $actor->id,
        ]);
        try {
            $movimiento->save();
        } catch (UniqueConstraintViolationException) {
            $this->conflicto('clave_operacion', 'La operación ya fue registrada. Consulta el libro de movimientos.');
        }

        $insumo->forceFill(['stock_actual' => (string) $saldo, 'updated_by' => $actor->id])->save();
        $this->auditoria->registrar('BODEGA', $movimiento->origen, $actor, 'movimientos_inventario', $movimiento->id,
            ['stock_actual' => (string) $anterior],
            $movimiento->only(['insumo_id', 'origen', 'sentido', 'cantidad', 'costo_unitario', 'clave_operacion', 'reversa_de_id', 'observacion'])
                + ['stock_actual' => (string) $saldo] + $contexto);

        return $movimiento;
    }

    // El servicio de bitácoras llama con el insumo bloqueado dentro de la confirmación.
    public function registrarConsumo(User $actor, Insumo $insumo, TipoBitacora $tipo, int $detalle, string $cantidad): void
    {
        $campo = $tipo === TipoBitacora::Alimentacion ? 'detalle_alimentacion_id' : 'detalle_sanidad_id';
        $this->asentar($actor, $insumo, [
            'origen' => strtoupper($tipo->value), 'sentido' => 'SALIDA', 'cantidad' => $cantidad,
            'costo_unitario' => $insumo->costo_unitario, $campo => $detalle,
            'clave_operacion' => (string) Str::uuid(),
        ], [$campo => $detalle]);
    }

    public function convertirCantidad(Insumo $insumo, int $origen, string $valor): BigDecimal
    {
        $ids = [$origen, $insumo->unidad_medida_id];
        $unidades = UnidadMedida::whereKey($ids)->where('estado', 1)->orderBy('id')->sharedLock()->get()->keyBy('id');
        $entrada = $unidades->get($origen);
        $stock = $unidades->get($insumo->unidad_medida_id);
        if (! $entrada || ! $stock || $entrada->dimension !== $stock->dimension) {
            throw ValidationException::withMessages(['unidad_medida_id' => 'Selecciona una unidad activa de la misma dimensión.']);
        }

        $cantidad = BigDecimal::of($valor);
        if ($entrada->dimension === 'CONTEO') {
            $this->entero($cantidad, 'cantidad');
        }
        try {
            $convertida = $cantidad->multipliedBy($entrada->factor_base)->dividedBy($stock->factor_base, 6);
        } catch (RoundingNecessaryException) {
            throw ValidationException::withMessages(['cantidad' => 'La conversión requiere más de seis decimales.']);
        }
        if ($stock->dimension === 'CONTEO') {
            $this->entero($convertida, 'cantidad');
        }
        if ($convertida->isGreaterThan('999999999999.999999')) {
            throw ValidationException::withMessages(['cantidad' => 'La cantidad convertida supera el rango del inventario.']);
        }

        return $convertida;
    }

    private function entero(BigDecimal $valor, string $campo): void
    {
        try {
            $valor->toScale(0);
        } catch (RoundingNecessaryException) {
            throw ValidationException::withMessages([$campo => 'Los conteos deben ser enteros.']);
        }
    }

    private function guardar(Insumo|CategoriaInsumo $modelo, array $datos, User $actor, string $unico): void
    {
        if (! $datos) {
            throw ValidationException::withMessages([$unico => 'Indica los campos que deseas modificar.']);
        }
        $modelo->forceFill($datos)->setAttribute($modelo->exists ? 'updated_by' : 'created_by', $actor->id);
        try {
            $modelo->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([$unico => 'El valor ya está registrado.']);
        }
        $modelo->refresh();
    }

    private function autorizar(User $actor): void
    {
        Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize('administrar', Insumo::class);
    }

    private function conflicto(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->status(409);
    }
}
