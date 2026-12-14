<?php

namespace App\Services;

use App\Models\EntregaLeche;
use App\Models\EntregaSemanalLeche;
use App\Models\Factura;
use App\Models\Producto;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LecheSemanal
{
    public function __construct(private Facturacion $facturacion, private Auditoria $auditoria) {}

    public static function hoy(): CarbonImmutable
    {
        $zona = config('bovicontrol.zona');
        $fechaPrueba = app()->environment('testing') ? config('bovicontrol.facturacion.fecha_semanal_pruebas') : null;

        return $fechaPrueba ? CarbonImmutable::parse($fechaPrueba, $zona) : CarbonImmutable::now($zona);
    }

    public static function exigirSabado(string $fecha): void
    {
        $hoy = self::hoy();
        if (! $hoy->isSaturday() || $hoy->toDateString() !== $fecha) {
            throw ValidationException::withMessages([
                'fecha_cierre' => 'La entrega, emisión y cobro de leche se registran el sábado de cierre.',
            ])->status(409);
        }
    }

    public function registrar(User $actor, array $datos): EntregaSemanalLeche
    {
        return DB::transaction(function () use ($actor, $datos) {
            $this->autorizar($actor);
            $fecha = $datos['fecha_cierre'];
            self::exigirSabado($fecha);
            $inicio = self::hoy()->subDays(7)->toDateString();

            $entregas = EntregaLeche::where('estado', 'CONFIRMADA')->where('fecha', '>=', $inicio)
                ->where('fecha', '<', $fecha)->orderBy('id')->lockForUpdate()->get();
            $semanal = new EntregaSemanalLeche;
            try {
                $semanal->forceFill([
                    'fecha_cierre' => $fecha, 'litros_entregados' => $datos['litros_entregados'],
                    'observacion' => $datos['observacion'] ?? null, 'created_by' => $actor->id,
                ])->save();
            } catch (UniqueConstraintViolationException) {
                $this->conflicto('fecha_cierre', 'Ya se registró la entrega de esta semana.');
            }

            $ids = $entregas->modelKeys();
            $producidos = DB::table('detalles_entregas_leche')->whereIn('entrega_leche_id', $ids)
                ->sharedLock()->get(['entrega_leche_id', 'litros_producidos'])->groupBy('entrega_leche_id');
            $aplicados = DB::table('detalles_facturas')->whereIn('entrega_leche_id', $ids)
                ->where('tipo', 'LECHE')->where('aplicado', 1)->sharedLock()->get(['entrega_leche_id', 'cantidad'])
                ->groupBy('entrega_leche_id');

            $restante = BigDecimal::of($datos['litros_entregados']);
            $origenes = [];
            foreach ($entregas->sortBy([['fecha', 'asc'], ['id', 'asc']]) as $ordeno) {
                if ($restante->isZero()) {
                    break;
                }
                $produccion = ($producidos[$ordeno->id] ?? collect())->reduce(
                    fn (BigDecimal $total, $detalle) => $total->plus($detalle->litros_producidos), BigDecimal::zero());
                $facturado = ($aplicados[$ordeno->id] ?? collect())->reduce(
                    fn (BigDecimal $total, $detalle) => $total->plus($detalle->cantidad), BigDecimal::zero());
                $disponible = $produccion->minus($facturado);
                if (! $disponible->isPositive()) {
                    continue;
                }

                $litros = $disponible->isLessThan($restante) ? $disponible : $restante;
                $origenes[] = ['entrega_semanal_leche_id' => $semanal->id, 'entrega_leche_id' => $ordeno->id,
                    'litros' => (string) $litros->toScale(6)];
                $restante = $restante->minus($litros);
            }

            if (! $restante->isZero()) {
                $this->conflicto('litros_entregados', 'La entrega supera los litros disponibles de los ordeños confirmados del sábado al viernes.');
            }
            DB::table('entrega_semanal_origenes')->insert($origenes);
            $this->auditoria->registrar('LECHE', 'REGISTRAR_ENTREGA_SEMANAL', $actor, $semanal->getTable(), $semanal->id,
                null, $semanal->only(['fecha_cierre', 'litros_entregados', 'observacion']) + ['origenes' => $origenes]);

            return $semanal->refresh();
        }, 3);
    }

    public function facturar(User $actor, EntregaSemanalLeche $entrega, array $datos): Factura
    {
        return DB::transaction(function () use ($actor, $entrega, $datos) {
            $this->autorizar($actor);
            $actual = EntregaSemanalLeche::lockForUpdate()->findOrFail($entrega->id);
            self::exigirSabado($actual->fecha_cierre);
            // Índice único de factura vigente como última barrera, incluso ante concurrencia.
            if (DB::table('facturas')->where('entrega_semanal_vigente_id', $actual->id)->sharedLock()->exists()) {
                $this->conflicto('entrega', 'Esta entrega semanal ya tiene una factura vigente.');
            }
            $producto = Producto::whereKey($datos['producto_id'])->where('tipo', 'LECHE')->where('estado', 1)->sharedLock()->first();
            if (! $producto) {
                throw ValidationException::withMessages(['producto_id' => 'Selecciona un producto activo de leche.']);
            }

            $filas = DB::table('entrega_semanal_origenes')->where('entrega_semanal_leche_id', $actual->id)
                ->orderBy('entrega_leche_id')->sharedLock()->get();
            if ($filas->isEmpty()) {
                $this->conflicto('entrega', 'La entrega semanal no tiene orígenes de ordeño.');
            }
            $detalles = $filas->map(fn ($fila) => [
                'producto_id' => $producto->id, 'entrega_leche_id' => $fila->entrega_leche_id, 'cantidad' => $fila->litros,
                'precio_unitario' => $datos['precio_unitario'] ?? null, 'tasa_impuesto' => $datos['tasa_impuesto'] ?? null,
            ])->all();

            return $this->facturacion->guardarBorrador($actor, $datos + ['detalles' => $detalles], semanal: $actual);
        }, 3);
    }

    private function autorizar(User $actor): void
    {
        Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize('operar', Factura::class);
    }

    private function conflicto(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->status(409);
    }
}
