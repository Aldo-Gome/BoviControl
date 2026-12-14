<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Cliente;
use App\Models\EntregaLeche;
use App\Models\EntregaSemanalLeche;
use App\Models\Factura;
use App\Models\Lote;
use App\Models\MetodoPago;
use App\Models\PagoFactura;
use App\Models\Producto;
use App\Models\SerieFacturacion;
use App\Models\UnidadMedida;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Facturacion
{
    public function __construct(
        private Auditoria $auditoria,
        private ProduccionLeche $leche
    ) {}

    public function listarClientes(array $filtros): LengthAwarePaginator
    {
        $consulta = Cliente::query();
        if (isset($filtros['buscar'])) {
            $patron = '%'.addcslashes($filtros['buscar'], '\\%_').'%';
            $consulta->where(fn ($q) => $q->whereLike('nombre', $patron)
                ->orWhereLike('identidad', $patron)
                ->orWhereLike('rtn', $patron));
        }
        if (isset($filtros['estado'])) {
            $consulta->where('estado', (int) $filtros['estado']);
        }

        return $consulta->orderBy('nombre')->paginate(15)->appends($filtros);
    }

    public function guardarCliente(User $actor, array $datos, ?Cliente $cliente = null): Cliente
    {
        return DB::transaction(function () use ($actor, $datos, $cliente) {
            $this->autorizar($actor, 'operar');
            $actual = $cliente ? Cliente::lockForUpdate()->findOrFail($cliente->id) : new Cliente;
            $campos = ['nombre', 'identidad', 'rtn', 'telefono', 'email', 'direccion', 'estado'];
            $antes = $cliente ? $actual->only($campos) : null;
            $limpios = Arr::only($datos, $campos);
            if (! $cliente && ! array_key_exists('estado', $limpios)) {
                $limpios['estado'] = true;
            }
            if (! $limpios) {
                throw ValidationException::withMessages(['nombre' => 'Indica los campos que deseas modificar.']);
            }
            try {
                $actual->forceFill($limpios + [$cliente ? 'updated_by' : 'created_by' => $actor->id])->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['identidad' => 'La identidad o el RTN ya están registrados.']);
            }
            $actual->refresh();
            $this->auditoria->registrar(
                'FACTURACION',
                $cliente ? 'ACTUALIZAR_CLIENTE' : 'CREAR_CLIENTE',
                $actor,
                'clientes',
                $actual->id,
                $antes,
                $actual->only($campos)
            );

            return $actual;
        }, 3);
    }

    public function listarProductos(array $filtros): LengthAwarePaginator
    {
        $consulta = Producto::query()->with('unidad');
        if (isset($filtros['buscar'])) {
            $patron = '%'.addcslashes($filtros['buscar'], '\\%_').'%';
            $consulta->where(fn ($q) => $q->whereLike('codigo', $patron)->orWhereLike('nombre', $patron));
        }
        if (isset($filtros['tipo'])) {
            $consulta->where('tipo', $filtros['tipo']);
        }
        if (isset($filtros['estado'])) {
            $consulta->where('estado', (int) $filtros['estado']);
        }

        return $consulta->orderBy('nombre')->paginate(15)->appends($filtros);
    }

    public function guardarProducto(User $actor, array $datos, ?Producto $producto = null): Producto
    {
        return DB::transaction(function () use ($actor, $datos, $producto) {
            $this->autorizar($actor, 'administrar');
            $actual = $producto ? Producto::lockForUpdate()->findOrFail($producto->id) : new Producto;
            $campos = ['codigo', 'nombre', 'tipo', 'unidad_medida_id', 'precio', 'estado'];
            $antes = $producto ? $actual->only($campos) : null;
            $limpios = Arr::only($datos, $campos);
            if (! $limpios) {
                throw ValidationException::withMessages(['nombre' => 'Indica los campos que deseas modificar.']);
            }

            if ($producto && (isset($limpios['tipo']) && $limpios['tipo'] !== $actual->tipo
                || isset($limpios['unidad_medida_id']) && (int) $limpios['unidad_medida_id'] !== (int) $actual->unidad_medida_id)) {
                if (DB::table('detalles_facturas')->where('producto_id', $actual->id)->sharedLock()->exists()) {
                    $this->conflicto('tipo', 'No se puede cambiar el tipo ni la unidad de un producto ya utilizado en facturas.');
                }
            }

            $tipo = $limpios['tipo'] ?? $actual->tipo;
            $unidadId = (int) ($limpios['unidad_medida_id'] ?? $actual->unidad_medida_id);
            $unidad = UnidadMedida::whereKey($unidadId)->where('estado', 1)->sharedLock()->first();
            if (! $unidad) {
                throw ValidationException::withMessages(['unidad_medida_id' => 'Selecciona una unidad activa.']);
            }
            if ($tipo === 'LECHE' && $unidad->codigo !== 'L') {
                throw ValidationException::withMessages(['unidad_medida_id' => 'Los productos de leche deben usar la unidad L.']);
            }
            if ($tipo === 'GANADO' && ! in_array($unidad->codigo, ['UND', 'KG'], true)) {
                throw ValidationException::withMessages(['unidad_medida_id' => 'Los productos de ganado deben usar UND o KG.']);
            }

            if (isset($limpios['precio'])) {
                $limpios['precio'] = (string) BigDecimal::of((string) $limpios['precio'])->toScale(4);
            }
            if (! $producto && ! array_key_exists('estado', $limpios)) {
                $limpios['estado'] = true;
            }

            try {
                $actual->forceFill($limpios + [$producto ? 'updated_by' : 'created_by' => $actor->id])->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['codigo' => 'El código de producto ya está registrado.']);
            }
            $actual->refresh()->load('unidad');
            $this->auditoria->registrar(
                'FACTURACION',
                $producto ? 'ACTUALIZAR_PRODUCTO' : 'CREAR_PRODUCTO',
                $actor,
                'productos',
                $actual->id,
                $antes,
                $actual->only($campos)
            );

            return $actual;
        }, 3);
    }

    public function guardarMetodoPago(User $actor, array $datos, ?MetodoPago $metodo = null): MetodoPago
    {
        return DB::transaction(function () use ($actor, $datos, $metodo) {
            $this->autorizar($actor, 'administrar');
            $actual = $metodo ? MetodoPago::lockForUpdate()->findOrFail($metodo->id) : new MetodoPago;
            $campos = ['codigo', 'nombre', 'estado'];
            $antes = $metodo ? $actual->only($campos) : null;
            $limpios = Arr::only($datos, $campos);
            if (! $limpios) {
                throw ValidationException::withMessages(['nombre' => 'Indica los campos que deseas modificar.']);
            }
            if (! $metodo && ! array_key_exists('estado', $limpios)) {
                $limpios['estado'] = true;
            }
            try {
                $actual->forceFill($limpios + [$metodo ? 'updated_by' : 'created_by' => $actor->id])->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['codigo' => 'El código o nombre del método de pago ya está registrado.']);
            }
            $actual->refresh();
            $this->auditoria->registrar(
                'FACTURACION',
                $metodo ? 'ACTUALIZAR_METODO_PAGO' : 'CREAR_METODO_PAGO',
                $actor,
                'metodos_pago',
                $actual->id,
                $antes,
                $actual->only($campos)
            );

            return $actual;
        }, 3);
    }

    public function guardarSerie(User $actor, array $datos, ?SerieFacturacion $serie = null): SerieFacturacion
    {
        return DB::transaction(function () use ($actor, $datos, $serie) {
            $this->autorizar($actor, 'administrar');
            $actual = $serie ? SerieFacturacion::lockForUpdate()->findOrFail($serie->id) : new SerieFacturacion;
            $campos = ['prefijo', 'estado'];
            $antes = $serie ? $actual->only($campos) : null;
            $limpios = Arr::only($datos, $campos);
            if (! $limpios) {
                throw ValidationException::withMessages(['prefijo' => 'Indica los campos que deseas modificar.']);
            }

            if ($serie && isset($limpios['prefijo']) && $limpios['prefijo'] !== $actual->prefijo) {
                $usada = $actual->correlativo_actual > 0
                    || DB::table('facturas')->where('serie_facturacion_id', $actual->id)->sharedLock()->exists();
                if ($usada) {
                    $this->conflicto('prefijo', 'No se puede modificar el prefijo de una serie que ya ha sido utilizada.');
                }
            }

            if (! $serie && ! array_key_exists('estado', $limpios)) {
                $limpios['estado'] = true;
            }
            try {
                $actual->forceFill($limpios + [$serie ? 'updated_by' : 'created_by' => $actor->id])->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['prefijo' => 'El prefijo de serie ya está registrado.']);
            }
            $actual->refresh();
            $this->auditoria->registrar(
                'FACTURACION',
                $serie ? 'ACTUALIZAR_SERIE' : 'CREAR_SERIE',
                $actor,
                'series_facturacion',
                $actual->id,
                $antes,
                $actual->only($campos)
            );

            return $actual;
        }, 3);
    }

    public function listarFacturas(array $filtros): LengthAwarePaginator
    {
        $consulta = Factura::query()->with(['cliente', 'serie']);
        if (isset($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }
        if (($filtros['canal'] ?? null) === 'ganado') {
            $consulta->whereNull('entrega_semanal_leche_id')
                ->whereDoesntHave('detalles', fn ($q) => $q->where('tipo', 'LECHE'));
        }
        if (isset($filtros['cliente_id'])) {
            $consulta->where('cliente_id', $filtros['cliente_id']);
        }
        if (isset($filtros['buscar'])) {
            $patron = '%'.addcslashes($filtros['buscar'], '\\%_').'%';
            $consulta->where(fn ($q) => $q->whereLike('numero_factura', $patron)
                ->orWhereHas('cliente', fn ($c) => $c->whereLike('nombre', $patron)));
        }

        return $consulta->orderByDesc('id')->paginate(15)->appends($filtros);
    }

    public function detalleFactura(Factura $factura): Collection
    {
        return DB::table('detalles_facturas')
            ->where('factura_id', $factura->id)
            ->join('productos', 'productos.id', '=', 'detalles_facturas.producto_id')
            ->join('unidades_medida', 'unidades_medida.id', '=', 'detalles_facturas.unidad_medida_id')
            ->leftJoin('animales', 'animales.id', '=', 'detalles_facturas.animal_id')
            ->leftJoin('entregas_leche', 'entregas_leche.id', '=', 'detalles_facturas.entrega_leche_id')
            ->orderBy('detalles_facturas.id')
            ->get([
                'detalles_facturas.*',
                'productos.codigo as producto_codigo',
                'productos.nombre as producto_nombre',
                'unidades_medida.codigo as unidad_codigo',
                'animales.arete as animal_arete',
                'entregas_leche.fecha as entrega_fecha',
                'entregas_leche.turno as entrega_turno',
            ]);
    }

    public function guardarBorrador(User $actor, array $datos, ?int $id = null, ?EntregaSemanalLeche $semanal = null): Factura
    {
        return DB::transaction(function () use ($actor, $datos, $id, $semanal) {
            $this->autorizar($actor, 'operar');
            $factura = $id ? Factura::lockForUpdate()->findOrFail($id) : new Factura;
            if ($factura->exists && $factura->estado !== 'BORRADOR') {
                $this->conflicto('estado', 'Solo se puede editar un borrador de factura.');
            }

            if (! SerieFacturacion::whereKey($datos['serie_facturacion_id'])->where('estado', 1)->sharedLock()->first(['id'])) {
                throw ValidationException::withMessages(['serie_facturacion_id' => 'Selecciona una serie de facturación activa.']);
            }
            if (! Cliente::whereKey($datos['cliente_id'])->where('estado', 1)->sharedLock()->first(['id'])) {
                throw ValidationException::withMessages(['cliente_id' => 'Selecciona un cliente activo.']);
            }

            [$detalles, $totales] = $this->normalizarDetalles($datos['detalles'] ?? []);
            if ($factura->entrega_semanal_leche_id !== null) {
                $this->conflicto('entrega', 'La factura semanal conserva los litros de su entrega. Anula el borrador si necesitas sustituirlo.');
            }
            if (! $semanal && ! (app()->environment('testing') && config('bovicontrol.facturacion.leche_directa'))
                && (collect($detalles)->contains('tipo', 'LECHE')
                    || ($id && $this->filas($factura)->where('tipo', 'LECHE')->sharedLock()->exists()))) {
                $this->conflicto('detalles', 'Usa el circuito de leche y selecciona una entrega semanal.');
            }
            $campos = ['serie_facturacion_id', 'cliente_id', 'entrega_semanal_leche_id', 'subtotal', 'descuento', 'impuesto', 'total', 'estado'];
            $antes = $id ? $factura->only($campos) + ['detalles' => $this->filas($factura)->get()->all()] : null;

            $factura->forceFill([
                'serie_facturacion_id' => $datos['serie_facturacion_id'],
                'cliente_id' => $datos['cliente_id'],
                'moneda' => 'HNL',
                'entrega_semanal_leche_id' => $semanal?->id,
                'subtotal' => $totales['subtotal'],
                'descuento' => $totales['descuento'],
                'impuesto' => $totales['impuesto'],
                'total' => $totales['total'],
                'estado' => 'BORRADOR',
                $id ? 'updated_by' : 'created_by' => $actor->id,
            ])->save();

            if ($id) {
                $this->filas($factura)->delete();
            }

            $ahora = now('UTC')->format('Y-m-d H:i:s.u');
            foreach ($detalles as $detalle) {
                DB::table('detalles_facturas')->insert($detalle + [
                    'factura_id' => $factura->id,
                    'aplicado' => 0,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            $this->auditoria->registrar(
                'FACTURACION',
                $id ? 'EDITAR_BORRADOR' : 'CREAR_BORRADOR',
                $actor,
                'facturas',
                $factura->id,
                $antes,
                $factura->only($campos) + ['detalles' => $detalles]
            );

            return $factura->load(['cliente', 'serie']);
        }, 3);
    }

    public function emitir(User $actor, int $id, string $clave): Factura
    {
        $clave = strtolower($clave);

        return DB::transaction(function () use ($actor, $id, $clave) {
            $this->autorizar($actor, 'operar');
            $factura = Factura::lockForUpdate()->findOrFail($id);

            if ($factura->estado === 'EMITIDA' && $factura->clave_emision === $clave) {
                return $factura->load(['cliente', 'serie']);
            }
            if ($factura->estado !== 'BORRADOR') {
                $this->conflicto('estado', 'Solo se puede emitir un borrador de factura.');
            }

            $serie = SerieFacturacion::lockForUpdate()->findOrFail($factura->serie_facturacion_id);
            if (! $serie->estado) {
                $this->conflicto('serie_facturacion_id', 'La serie de facturación dejó de estar activa.');
            }

            $cliente = Cliente::sharedLock()->findOrFail($factura->cliente_id);
            if (! $cliente->estado) {
                $this->conflicto('cliente_id', 'El cliente dejó de estar activo.');
            }

            $detalles = $this->filas($factura)->sharedLock()->get();
            if ($detalles->isEmpty()) {
                $this->conflicto('detalles', 'Agrega al menos una línea antes de emitir.');
            }

            if ($factura->entrega_semanal_leche_id !== null) {
                LecheSemanal::exigirSabado(EntregaSemanalLeche::findOrFail($factura->entrega_semanal_leche_id)->fecha_cierre);
            } elseif (! (app()->environment('testing') && config('bovicontrol.facturacion.leche_directa')) && $detalles->contains('tipo', 'LECHE')) {
                $this->conflicto('detalles', 'Emite la leche desde una entrega semanal.');
            }

            $productoIds = $detalles->pluck('producto_id')->unique()->sort()->values();
            $productos = Producto::whereKey($productoIds->all())->where('estado', 1)
                ->orderBy('id')->sharedLock()->get()->keyBy('id');
            if ($productos->count() !== $productoIds->count()) {
                $this->conflicto('detalles', 'Uno o más productos dejaron de estar activos.');
            }

            $animalIds = $detalles->whereNotNull('animal_id')->pluck('animal_id')->unique()->sort()->values();
            $animales = $animalIds->isNotEmpty()
                ? Animal::whereKey($animalIds->all())->where('estado', 'ACTIVO')
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();
            if ($animales->count() !== $animalIds->count()) {
                $this->conflicto('detalles', 'Uno o más animales dejaron de estar activos.');
            }
            $intervalos = $animalIds->isNotEmpty()
                ? DB::table('historial_lotes')->whereIn('animal_id', $animalIds->all())
                    ->whereNull('fecha_salida')->orderBy('id')->lockForUpdate()->get()->keyBy('animal_id')
                : collect();

            $entregaIds = $detalles->whereNotNull('entrega_leche_id')->pluck('entrega_leche_id')->unique()->sort()->values();
            $entregas = $entregaIds->isNotEmpty()
                ? EntregaLeche::whereKey($entregaIds->all())->where('estado', 'CONFIRMADA')
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();
            if ($entregas->count() !== $entregaIds->count()) {
                $this->conflicto('detalles', 'Una o más entregas de leche ya no están confirmadas.');
            }

            foreach ($detalles->whereNotNull('entrega_leche_id')->groupBy('entrega_leche_id') as $entregaId => $lineas) {
                $solicitado = $lineas->reduce(
                    fn (BigDecimal $suma, $linea) => $suma->plus($linea->cantidad),
                    BigDecimal::zero()
                );
                $producido = BigDecimal::of((string) (DB::table('detalles_entregas_leche')
                    ->where('entrega_leche_id', $entregaId)->sharedLock()->sum('litros_producidos') ?? '0'));
                $aplicado = BigDecimal::of((string) (DB::table('detalles_facturas')
                    ->where('entrega_leche_id', $entregaId)->where('tipo', 'LECHE')
                    ->where('aplicado', 1)->sharedLock()->sum('cantidad') ?? '0'));
                $disponible = $producido->minus($aplicado);
                if ($solicitado->isGreaterThan($disponible)) {
                    $this->conflicto('detalles', "Litros disponibles insuficientes en la entrega #$entregaId.");
                }
            }

            $ahora = now('UTC')->format('Y-m-d H:i:s.u');
            $correlativo = $serie->correlativo_actual + 1;
            $serie->forceFill(['correlativo_actual' => $correlativo, 'updated_by' => $actor->id])->save();
            $numero = $serie->prefijo.'-'.str_pad((string) $correlativo, 8, '0', STR_PAD_LEFT);

            try {
                $factura->forceFill([
                    'correlativo' => $correlativo,
                    'numero_factura' => $numero,
                    'cliente_nombre' => $cliente->nombre,
                    'cliente_documento' => $cliente->rtn ?: $cliente->identidad,
                    'cliente_direccion' => $cliente->direccion,
                    'estado' => 'EMITIDA',
                    'emitido_at' => $ahora,
                    'emitido_by' => $actor->id,
                    'clave_emision' => $clave,
                    'updated_by' => $actor->id,
                ])->save();

                foreach ($detalles as $detalle) {
                    $intervaloId = null;
                    if ($detalle->tipo === 'GANADO') {
                        $intervalo = $intervalos->get($detalle->animal_id);
                        if ($intervalo) {
                            DB::table('historial_lotes')->where('id', $intervalo->id)->update([
                                'fecha_salida' => $ahora,
                                'motivo_salida' => "Venta factura $numero",
                                'updated_at' => $ahora,
                                'updated_by' => $actor->id,
                            ]);
                            $intervaloId = $intervalo->id;
                        }
                        DB::table('animales')->where('id', $detalle->animal_id)->update([
                            'estado' => 'VENDIDO',
                            'updated_at' => $ahora,
                            'updated_by' => $actor->id,
                        ]);
                    }
                    DB::table('detalles_facturas')->where('id', $detalle->id)->update([
                        'aplicado' => 1,
                        'historial_lote_venta_id' => $intervaloId,
                        'updated_at' => $ahora,
                    ]);
                }
            } catch (UniqueConstraintViolationException) {
                $this->conflicto('clave_emision', 'La clave de emisión o alguno de los animales ya fue utilizado en otra factura emitida.');
            }

            $this->auditoria->registrar(
                'FACTURACION',
                'EMITIR',
                $actor,
                'facturas',
                $factura->id,
                ['estado' => 'BORRADOR'],
                [
                    'estado' => 'EMITIDA',
                    'numero_factura' => $numero,
                    'clave_emision' => $clave,
                    'total' => $factura->total,
                ]
            );

            return $factura->load(['cliente', 'serie']);
        }, 3);
    }

    public function pagosFactura(Factura $factura): Collection
    {
        return PagoFactura::with('metodo')
            ->where('factura_id', $factura->id)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{cobros_netos: string, saldo_pendiente: string, estado_pago: string}
     */
    public function cartera(Factura $factura): array
    {
        $pagos = DB::table('pagos_facturas')
            ->where('factura_id', $factura->id)
            ->get(['tipo', 'monto']);

        $neto = $pagos->reduce(function (BigDecimal $suma, $pago) {
            return $pago->tipo === 'COBRO'
                ? $suma->plus($pago->monto)
                : $suma->minus($pago->monto);
        }, BigDecimal::zero())->toScale(2);

        $total = BigDecimal::of((string) $factura->total)->toScale(2);
        $saldo = $total->minus($neto)->toScale(2);

        $estadoPago = match (true) {
            $factura->estado !== 'EMITIDA' => 'NO_APLICA',
            $neto->isZero() => 'PENDIENTE',
            $saldo->isPositive() => 'PARCIAL',
            default => 'PAGADA',
        };

        return [
            'cobros_netos' => (string) $neto,
            'saldo_pendiente' => (string) $saldo,
            'estado_pago' => $estadoPago,
        ];
    }

    public function cobrar(User $actor, int $facturaId, array $datos): PagoFactura
    {
        $clave = strtolower($datos['clave_operacion']);

        return DB::transaction(function () use ($actor, $facturaId, $datos, $clave) {
            $this->autorizar($actor, 'operar');
            $factura = Factura::lockForUpdate()->findOrFail($facturaId);
            if ($factura->estado !== 'EMITIDA') {
                $this->conflicto('estado', 'Solo se pueden registrar cobros en facturas emitidas.');
            }

            $existente = PagoFactura::where('clave_operacion', $clave)->sharedLock()->first();
            if ($existente) {
                if ((int) $existente->factura_id === $factura->id && $existente->tipo === 'COBRO') {
                    return $existente->load('metodo');
                }
                $this->conflicto('clave_operacion', 'La clave de operación ya fue utilizada.');
            }

            if ($factura->entrega_semanal_leche_id !== null) {
                LecheSemanal::exigirSabado(EntregaSemanalLeche::findOrFail($factura->entrega_semanal_leche_id)->fecha_cierre);
            }

            if (! MetodoPago::whereKey($datos['metodo_pago_id'])->where('estado', 1)->sharedLock()->first(['id'])) {
                throw ValidationException::withMessages(['metodo_pago_id' => 'Selecciona un método de pago activo.']);
            }

            $monto = BigDecimal::of((string) $datos['monto'])->toScale(2);
            if (! $monto->isPositive()) {
                throw ValidationException::withMessages(['monto' => 'El monto debe ser mayor que cero.']);
            }

            $pagos = DB::table('pagos_facturas')->where('factura_id', $factura->id)->sharedLock()->get(['tipo', 'monto']);
            $neto = $pagos->reduce(
                fn (BigDecimal $suma, $p) => $p->tipo === 'COBRO' ? $suma->plus($p->monto) : $suma->minus($p->monto),
                BigDecimal::zero()
            );
            $saldo = BigDecimal::of((string) $factura->total)->minus($neto);
            if ($monto->isGreaterThan($saldo)) {
                $this->conflicto('monto', 'El monto supera el saldo pendiente de la factura.');
            }

            $pago = new PagoFactura;
            $pago->forceFill([
                'factura_id' => $factura->id,
                'metodo_pago_id' => $datos['metodo_pago_id'],
                'tipo' => 'COBRO',
                'monto' => (string) $monto,
                'fecha' => now('UTC')->format('Y-m-d H:i:s.u'),
                'referencia' => $datos['referencia'] ?? null,
                'motivo' => null,
                'reversa_de_id' => null,
                'clave_operacion' => $clave,
                'created_by' => $actor->id,
            ]);

            try {
                $pago->save();
            } catch (UniqueConstraintViolationException) {
                $this->conflicto('clave_operacion', 'La clave de operación ya fue utilizada.');
            }

            $this->auditoria->registrar(
                'FACTURACION',
                'COBRAR',
                $actor,
                'pagos_facturas',
                $pago->id,
                null,
                $pago->only(['factura_id', 'metodo_pago_id', 'tipo', 'monto', 'referencia', 'clave_operacion'])
            );

            return $pago->load('metodo');
        }, 3);
    }

    public function revertirPago(User $actor, int $facturaId, int $pagoId, array $datos): PagoFactura
    {
        $clave = strtolower($datos['clave_operacion']);

        return DB::transaction(function () use ($actor, $facturaId, $pagoId, $datos, $clave) {
            $this->autorizar($actor, 'administrar');
            $factura = Factura::lockForUpdate()->findOrFail($facturaId);
            if ($factura->estado !== 'EMITIDA') {
                $this->conflicto('estado', 'Solo se pueden revertir cobros de facturas emitidas.');
            }

            $original = PagoFactura::where('factura_id', $factura->id)->lockForUpdate()->findOrFail($pagoId);
            if ($original->tipo !== 'COBRO') {
                $this->conflicto('tipo', 'Solo se pueden revertir asientos de cobro.');
            }
            if (PagoFactura::where('reversa_de_id', $original->id)->sharedLock()->exists()) {
                $this->conflicto('reversa_de_id', 'Este cobro ya tiene un reverso registrado.');
            }

            $reverso = new PagoFactura;
            $reverso->forceFill([
                'factura_id' => $factura->id,
                'metodo_pago_id' => $original->metodo_pago_id,
                'tipo' => 'REVERSO',
                'monto' => $original->monto,
                'fecha' => now('UTC')->format('Y-m-d H:i:s.u'),
                'referencia' => $datos['referencia'] ?? $original->referencia,
                'motivo' => $datos['motivo'],
                'reversa_de_id' => $original->id,
                'clave_operacion' => $clave,
                'created_by' => $actor->id,
            ]);

            try {
                $reverso->save();
            } catch (UniqueConstraintViolationException) {
                $this->conflicto('clave_operacion', 'La clave de operación o el reverso ya fue registrado.');
            }

            $this->auditoria->registrar(
                'FACTURACION',
                'REVERTIR_PAGO',
                $actor,
                'pagos_facturas',
                $reverso->id,
                ['reversa_de_id' => $original->id],
                $reverso->only(['factura_id', 'metodo_pago_id', 'tipo', 'monto', 'motivo', 'reversa_de_id', 'clave_operacion'])
            );

            return $reverso->load('metodo');
        }, 3);
    }

    public function anular(User $actor, int $facturaId, string $motivo, ?int $loteRetornoId = null): Factura
    {
        return DB::transaction(function () use ($actor, $facturaId, $motivo, $loteRetornoId) {
            $factura = Factura::lockForUpdate()->findOrFail($facturaId);
            if ($factura->estado === 'ANULADA') {
                $this->conflicto('estado', 'La factura ya se encuentra anulada.');
            }

            $ahora = now('UTC')->format('Y-m-d H:i:s.u');

            if ($factura->estado === 'BORRADOR') {
                $this->autorizar($actor, 'operar');
                $cambios = [
                    'estado' => 'ANULADA',
                    'anulado_at' => $ahora,
                    'anulado_by' => $actor->id,
                    'motivo_anulacion' => $motivo,
                ];
                $factura->forceFill($cambios + ['updated_by' => $actor->id])->save();
                $this->auditoria->registrar('FACTURACION', 'ANULAR_BORRADOR', $actor, 'facturas', $factura->id, ['estado' => 'BORRADOR'], $cambios);

                return $factura->load(['cliente', 'serie']);
            }

            $this->autorizar($actor, 'administrar');

            $pagos = DB::table('pagos_facturas')->where('factura_id', $factura->id)->sharedLock()->get(['tipo', 'monto']);
            $neto = $pagos->reduce(
                fn (BigDecimal $suma, $p) => $p->tipo === 'COBRO' ? $suma->plus($p->monto) : $suma->minus($p->monto),
                BigDecimal::zero()
            );
            if (! $neto->isZero()) {
                $this->conflicto('estado', 'No se puede anular una factura emitida con cobro neto positivo.');
            }

            $detalles = $this->filas($factura)->sharedLock()->get();
            $animalIds = $detalles->whereNotNull('animal_id')->pluck('animal_id')->unique()->sort()->values();
            $animales = $animalIds->isNotEmpty()
                ? Animal::whereKey($animalIds->all())->where('estado', 'VENDIDO')
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();
            if ($animales->count() !== $animalIds->count()) {
                $this->conflicto('detalles', 'Uno o más animales vendidos ya no están disponibles para retorno.');
            }

            $loteRetorno = null;
            if ($loteRetornoId !== null) {
                $loteRetorno = Lote::whereKey($loteRetornoId)->where('estado', 1)->lockForUpdate()->first();
                if (! $loteRetorno) {
                    throw ValidationException::withMessages(['lote_retorno_id' => 'Selecciona un lote de retorno activo.']);
                }
                if ($animalIds->isNotEmpty()) {
                    $ocupados = DB::table('historial_lotes')->where('lote_id', $loteRetorno->id)
                        ->whereNull('fecha_salida')->sharedLock()->count();
                    if ($ocupados + $animalIds->count() > $loteRetorno->capacidad) {
                        $this->conflicto('lote_retorno_id', 'El lote de retorno no tiene cupo suficiente.');
                    }
                }
            }

            $entregaIds = $detalles->whereNotNull('entrega_leche_id')->pluck('entrega_leche_id')->unique()->sort()->values();
            if ($entregaIds->isNotEmpty()) {
                EntregaLeche::whereKey($entregaIds->all())->orderBy('id')->lockForUpdate()->get(['id']);
            }

            DB::table('detalles_facturas')->where('factura_id', $factura->id)->update([
                'aplicado' => 0,
                'updated_at' => $ahora,
            ]);

            foreach ($animalIds as $animalId) {
                DB::table('animales')->where('id', $animalId)->update([
                    'estado' => 'ACTIVO',
                    'updated_at' => $ahora,
                    'updated_by' => $actor->id,
                ]);
                if ($loteRetorno) {
                    DB::table('historial_lotes')->insert([
                        'animal_id' => $animalId,
                        'lote_id' => $loteRetorno->id,
                        'fecha_ingreso' => $ahora,
                        'fecha_salida' => null,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                        'created_by' => $actor->id,
                    ]);
                }
            }

            $cambios = [
                'estado' => 'ANULADA',
                'anulado_at' => $ahora,
                'anulado_by' => $actor->id,
                'motivo_anulacion' => $motivo,
            ];
            $factura->forceFill($cambios + ['updated_by' => $actor->id])->save();

            $this->auditoria->registrar(
                'FACTURACION',
                'ANULAR',
                $actor,
                'facturas',
                $factura->id,
                ['estado' => 'EMITIDA'],
                $cambios + ['lote_retorno_id' => $loteRetornoId]
            );

            return $factura->load(['cliente', 'serie']);
        }, 3);
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array{subtotal: string, descuento: string, impuesto: string, total: string}}
     */
    private function normalizarDetalles(array $detalles): array
    {
        $productoIds = array_values(array_unique(array_column($detalles, 'producto_id')));
        $productos = Producto::with('unidad')->whereKey($productoIds)->where('estado', 1)->sharedLock()->get()->keyBy('id');

        $animalIds = array_values(array_unique(array_filter(array_column($detalles, 'animal_id'))));
        $animales = $animalIds ? Animal::whereKey($animalIds)->where('estado', 'ACTIVO')->sharedLock()->get()->keyBy('id') : collect();

        $entregaIds = array_values(array_unique(array_filter(array_column($detalles, 'entrega_leche_id'))));
        $entregas = $entregaIds ? EntregaLeche::whereKey($entregaIds)->where('estado', 'CONFIRMADA')->sharedLock()->get()->keyBy('id') : collect();

        $filas = [];
        $animalesVistos = [];
        $litrosPorEntrega = [];
        $sumSubtotal = BigDecimal::zero();
        $sumDescuento = BigDecimal::zero();
        $sumImpuesto = BigDecimal::zero();
        $sumTotal = BigDecimal::zero();

        foreach ($detalles as $i => $detalle) {
            $producto = $productos->get((int) $detalle['producto_id']);
            if (! $producto) {
                throw ValidationException::withMessages(["detalles.$i.producto_id" => 'Selecciona un producto activo.']);
            }

            $cantidad = BigDecimal::of((string) $detalle['cantidad'])->toScale(6);
            if (! $cantidad->isPositive()) {
                throw ValidationException::withMessages(["detalles.$i.cantidad" => 'La cantidad debe ser mayor que cero.']);
            }

            $animalId = null;
            $entregaId = null;
            if ($producto->tipo === 'LECHE') {
                $entregaId = isset($detalle['entrega_leche_id']) ? (int) $detalle['entrega_leche_id'] : null;
                if (! $entregaId || ! $entregas->has($entregaId)) {
                    throw ValidationException::withMessages(["detalles.$i.entrega_leche_id" => 'Selecciona una entrega de leche confirmada.']);
                }
                if (($detalle['animal_id'] ?? null) !== null) {
                    throw ValidationException::withMessages(["detalles.$i.animal_id" => 'Las líneas de leche no llevan animal.']);
                }
                $litrosPorEntrega[$entregaId] = ($litrosPorEntrega[$entregaId] ?? BigDecimal::zero())->plus($cantidad);
                $disponible = BigDecimal::of($this->leche->resumen($entregas->get($entregaId))['litros_disponibles']);
                if ($litrosPorEntrega[$entregaId]->isGreaterThan($disponible)) {
                    throw ValidationException::withMessages(["detalles.$i.cantidad" => 'La cantidad supera los litros disponibles de la entrega.']);
                }
            } else {
                $animalId = isset($detalle['animal_id']) ? (int) $detalle['animal_id'] : null;
                if (! $animalId || ! $animales->has($animalId)) {
                    throw ValidationException::withMessages(["detalles.$i.animal_id" => 'Selecciona un animal activo.']);
                }
                if (($detalle['entrega_leche_id'] ?? null) !== null) {
                    throw ValidationException::withMessages(["detalles.$i.entrega_leche_id" => 'Las líneas de ganado no llevan entrega de leche.']);
                }
                if (isset($animalesVistos[$animalId])) {
                    throw ValidationException::withMessages(["detalles.$i.animal_id" => 'El animal ya figura en esta factura.']);
                }
                $animalesVistos[$animalId] = true;
                if ($producto->unidad->codigo === 'UND' && ! $cantidad->isEqualTo(1)) {
                    throw ValidationException::withMessages(["detalles.$i.cantidad" => 'Para ganado por cabeza (UND) la cantidad debe ser 1.']);
                }
            }

            $precio = BigDecimal::of((string) ($detalle['precio_unitario'] ?? $producto->precio))->toScale(4);
            $descuento = BigDecimal::of((string) ($detalle['descuento'] ?? '0'))->toScale(2);
            $tasa = BigDecimal::of((string) ($detalle['tasa_impuesto'] ?? '0'))->toScale(6);

            $subtotal = $cantidad->multipliedBy($precio)->toScale(2, RoundingMode::HalfUp);
            if ($descuento->isGreaterThan($subtotal)) {
                throw ValidationException::withMessages(["detalles.$i.descuento" => 'El descuento no puede superar el subtotal de la línea.']);
            }
            $base = $subtotal->minus($descuento);
            $impuesto = $base->multipliedBy($tasa)->toScale(2, RoundingMode::HalfUp);
            $total = $base->plus($impuesto);

            $sumSubtotal = $sumSubtotal->plus($subtotal);
            $sumDescuento = $sumDescuento->plus($descuento);
            $sumImpuesto = $sumImpuesto->plus($impuesto);
            $sumTotal = $sumTotal->plus($total);

            $filas[] = [
                'producto_id' => $producto->id,
                'tipo' => $producto->tipo,
                'unidad_medida_id' => $producto->unidad_medida_id,
                'animal_id' => $animalId,
                'entrega_leche_id' => $entregaId,
                'historial_lote_venta_id' => null,
                'descripcion' => trim((string) ($detalle['descripcion'] ?? '')) ?: $producto->nombre,
                'cantidad' => (string) $cantidad,
                'precio_unitario' => (string) $precio,
                'subtotal' => (string) $subtotal,
                'descuento' => (string) $descuento,
                'tasa_impuesto' => (string) $tasa,
                'impuesto' => (string) $impuesto,
                'total' => (string) $total,
            ];
        }

        return [$filas, [
            'subtotal' => (string) $sumSubtotal->toScale(2),
            'descuento' => (string) $sumDescuento->toScale(2),
            'impuesto' => (string) $sumImpuesto->toScale(2),
            'total' => (string) $sumTotal->toScale(2),
        ]];
    }

    private function filas(Factura $factura)
    {
        return DB::table('detalles_facturas')->where('factura_id', $factura->id)->orderBy('id');
    }

    private function autorizar(User $actor, string $permiso): void
    {
        Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize($permiso, Factura::class);
    }

    private function conflicto(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->status(409);
    }
}
