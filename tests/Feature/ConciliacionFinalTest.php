<?php

namespace Tests\Feature;

use App\Enums\TipoBitacora;
use App\Models\Rol;
use App\Models\User;
use App\Services\Bitacoras;
use App\Services\Bodega;
use App\Services\Facturacion;
use App\Services\Hato;
use App\Services\Lotes;
use App\Services\ProduccionLeche;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConciliacionFinalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['bovicontrol.facturacion.leche_directa' => true]);
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
    }

    public function test_v13_conciliacion_integral_sin_descuadres_y_planes_explain(): void
    {
        $admin = User::factory()->create(['rol_id' => Rol::where('codigo', 'administrador')->sole()->id]);
        $this->actingAs($admin);

        // 1. Catálogos base
        $raza = DB::table('razas')->insertGetId(['nombre' => 'Jersey']);
        $cat = DB::table('categorias_animales')->insertGetId(['nombre' => 'Vaca']);
        $prop = DB::table('propositos_productivos')->insertGetId(['nombre' => 'Doble propósito']);
        $catIns = DB::table('categorias_insumos')->insertGetId(['nombre' => 'Concentrados']);
        $kg = DB::table('unidades_medida')->where('codigo', 'KG')->sole()->id;
        $g = DB::table('unidades_medida')->where('codigo', 'G')->sole()->id;
        $l = DB::table('unidades_medida')->where('codigo', 'L')->sole()->id;
        $und = DB::table('unidades_medida')->where('codigo', 'UND')->sole()->id;

        // 2. Hato y lotes
        $hato = app(Hato::class);
        $lotes = app(Lotes::class);
        $lote = $lotes->guardar($admin, ['nombre' => 'Potrero V13', 'capacidad' => 5, 'tipo' => 'POTRERO']);
        $vaca = $hato->registrar($admin, [
            'arete' => 'V13-H1', 'sexo' => 'H', 'raza_id' => $raza, 'categoria_animal_id' => $cat, 'proposito_productivo_id' => $prop,
        ]);
        $novillo = $hato->registrar($admin, [
            'arete' => 'V13-M1', 'sexo' => 'M', 'raza_id' => $raza, 'categoria_animal_id' => $cat, 'proposito_productivo_id' => $prop,
        ]);
        $lotes->mover($admin, $vaca, $lote->id, null, null);
        $lotes->mover($admin, $novillo, $lote->id, null, null);

        // 3. Bodega y alimentación
        $bodega = app(Bodega::class);
        $insumo = $bodega->guardarInsumo($admin, [
            'codigo' => 'V13-INS', 'nombre' => 'Sal mineral', 'categoria_insumo_id' => $catIns,
            'unidad_medida_id' => $kg, 'stock_minimo' => '1.000000', 'costo_unitario' => '25.0000',
        ]);
        $bodega->registrar($admin, $insumo, [
            'origen' => 'APERTURA', 'cantidad' => '10.000000', 'unidad_medida_id' => $kg, 'clave_operacion' => (string) Str::uuid(),
        ]);

        $bitacoras = app(Bitacoras::class);
        $bitacora = $bitacoras->guardar($admin, TipoBitacora::Alimentacion, [
            'fecha' => now('America/Tegucigalpa')->addMinute()->format('Y-m-d\TH:i:s'),
            'lote_id' => $lote->id,
            'detalles' => [['animal_id' => $vaca->id, 'insumo_id' => $insumo->id, 'cantidad' => '500', 'unidad_medida_id' => $g]],
        ]);
        $bitacoras->confirmar($admin, TipoBitacora::Alimentacion, $bitacora->id, (string) Str::uuid());

        // 4. Producción lechera
        $leche = app(ProduccionLeche::class);
        $manana = now('America/Tegucigalpa')->addDay()->toDateString();
        $entrega = $leche->guardar($admin, [
            'fecha' => $manana, 'lote_id' => $lote->id, 'turno' => 'AM',
            'detalles' => [['animal_id' => $vaca->id, 'litros_producidos' => '30.000000']],
        ]);
        $leche->confirmar($admin, $entrega->id, (string) Str::uuid());

        // 5. Facturación: emisión, cobro parcial, reverso, anulación y nueva venta
        $facturacion = app(Facturacion::class);
        $cliente = $facturacion->guardarCliente($admin, ['nombre' => 'Cliente V13']);
        $serie = $facturacion->guardarSerie($admin, ['prefijo' => 'V13']);
        $metodo = $facturacion->guardarMetodoPago($admin, ['codigo' => 'EF-V13', 'nombre' => 'Efectivo V13']);
        $prodL = $facturacion->guardarProducto($admin, [
            'codigo' => 'L-V13', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $l, 'precio' => '18.0000',
        ]);
        $prodG = $facturacion->guardarProducto($admin, [
            'codigo' => 'G-V13', 'nombre' => 'Novillo', 'tipo' => 'GANADO', 'unidad_medida_id' => $und, 'precio' => '15000.0000',
        ]);

        $f1 = $facturacion->guardarBorrador($admin, [
            'serie_facturacion_id' => $serie->id, 'cliente_id' => $cliente->id,
            'detalles' => [
                ['producto_id' => $prodL->id, 'entrega_leche_id' => $entrega->id, 'cantidad' => '12.500000', 'descuento' => '5.00', 'tasa_impuesto' => '0.100000'],
                ['producto_id' => $prodG->id, 'animal_id' => $novillo->id, 'cantidad' => '1'],
            ],
        ]);
        $facturacion->emitir($admin, $f1->id, (string) Str::uuid());
        $pago = $facturacion->cobrar($admin, $f1->id, [
            'metodo_pago_id' => $metodo->id, 'monto' => '1000.00', 'clave_operacion' => (string) Str::uuid(),
        ]);
        $facturacion->revertirPago($admin, $f1->id, $pago->id, [
            'motivo' => 'Conciliación', 'clave_operacion' => (string) Str::uuid(),
        ]);
        $facturacion->anular($admin, $f1->id, 'Anulación V13', $lote->id);

        $f2 = $facturacion->guardarBorrador($admin, [
            'serie_facturacion_id' => $serie->id, 'cliente_id' => $cliente->id,
            'detalles' => [
                ['producto_id' => $prodL->id, 'entrega_leche_id' => $entrega->id, 'cantidad' => '10.000000'],
                ['producto_id' => $prodG->id, 'animal_id' => $novillo->id, 'cantidad' => '1'],
            ],
        ]);
        $facturacion->emitir($admin, $f2->id, (string) Str::uuid());
        $facturacion->cobrar($admin, $f2->id, [
            'metodo_pago_id' => $metodo->id, 'monto' => '5000.00', 'clave_operacion' => (string) Str::uuid(),
        ]);

        // --- CONCILIACIÓN DE LOS 5 DOMINIOS (§2.12) ---

        // A. Inventario: stock_actual == Σ entradas - Σ salidas
        $descuadresInv = DB::select("
            SELECT i.id, i.stock_actual,
                   COALESCE(SUM(CASE WHEN m.sentido = 'ENTRADA' THEN m.cantidad ELSE -m.cantidad END), 0) AS calculado
            FROM insumos i
            LEFT JOIN movimientos_inventario m ON m.insumo_id = i.id
            GROUP BY i.id, i.stock_actual
            HAVING i.stock_actual <> calculado
        ");
        $this->assertCount(0, $descuadresInv);

        // B. Leche: disponible >= 0 y derivado exacto
        $descuadresLeche = DB::select("
            SELECT e.id,
                   COALESCE(p.producido, 0) AS producido,
                   COALESCE(f.aplicado, 0) AS aplicado
            FROM entregas_leche e
            LEFT JOIN (SELECT entrega_leche_id, SUM(litros_producidos) AS producido FROM detalles_entregas_leche GROUP BY entrega_leche_id) p
                ON p.entrega_leche_id = e.id
            LEFT JOIN (SELECT entrega_leche_id, SUM(cantidad) AS aplicado FROM detalles_facturas WHERE tipo = 'LECHE' AND aplicado = 1 GROUP BY entrega_leche_id) f
                ON f.entrega_leche_id = e.id
            WHERE COALESCE(f.aplicado, 0) > COALESCE(p.producido, 0)
        ");
        $this->assertCount(0, $descuadresLeche);

        // C. Animales vendidos: estado VENDIDO coincide exactamente con detalles_facturas(aplicado=1)
        $descuadresAnimales = DB::select("
            SELECT a.id, a.estado, COUNT(d.id) AS ventas_activas
            FROM animales a
            LEFT JOIN detalles_facturas d ON d.animal_vendido_id = a.id
            GROUP BY a.id, a.estado
            HAVING (a.estado = 'VENDIDO' AND ventas_activas <> 1)
                OR (a.estado <> 'VENDIDO' AND ventas_activas <> 0)
        ");
        $this->assertCount(0, $descuadresAnimales);

        // D. Cabecera de facturas: totales == suma de líneas y aplicado == estado EMITIDA
        $descuadresFacturas = DB::select("
            SELECT f.id
            FROM facturas f
            LEFT JOIN (
                SELECT factura_id,
                       COALESCE(SUM(subtotal), 0) AS s,
                       COALESCE(SUM(descuento), 0) AS d,
                       COALESCE(SUM(impuesto), 0) AS i,
                       COALESCE(SUM(total), 0) AS t,
                       COALESCE(SUM(CASE WHEN aplicado = 1 THEN 1 ELSE 0 END), 0) AS apl,
                       COUNT(*) AS lineas
                FROM detalles_facturas
                GROUP BY factura_id
            ) x ON x.factura_id = f.id
            WHERE f.subtotal <> COALESCE(x.s, 0)
               OR f.descuento <> COALESCE(x.d, 0)
               OR f.impuesto <> COALESCE(x.i, 0)
               OR f.total <> COALESCE(x.t, 0)
               OR (f.estado = 'EMITIDA' AND COALESCE(x.apl, 0) <> COALESCE(x.lineas, 0))
               OR (f.estado <> 'EMITIDA' AND COALESCE(x.apl, 0) <> 0)
        ");
        $this->assertCount(0, $descuadresFacturas);

        // E. Pagos netos: 0 <= cobros_netos <= total en emitidas, y 0 en anuladas
        $descuadresPagos = DB::select("
            SELECT f.id, f.estado, f.total,
                   COALESCE(SUM(CASE WHEN p.tipo = 'COBRO' THEN p.monto ELSE -p.monto END), 0) AS neto
            FROM facturas f
            LEFT JOIN pagos_facturas p ON p.factura_id = f.id
            GROUP BY f.id, f.estado, f.total
            HAVING neto < 0
                OR (f.estado = 'EMITIDA' AND neto > f.total)
                OR (f.estado = 'ANULADA' AND neto <> 0)
        ");
        $this->assertCount(0, $descuadresPagos);

        // Verificación numérica puntual del escenario
        $resumenLeche = $leche->resumen($entrega);
        $this->assertSame('30.000000', $resumenLeche['produccion']);
        $this->assertSame('10.000000', $resumenLeche['litros_aplicados']);
        $this->assertSame('20.000000', $resumenLeche['litros_disponibles']);
        $this->assertTrue(BigDecimal::of($facturacion->cartera($f2->fresh())['saldo_pendiente'])->isEqualTo('10180.00'));

        // --- PLANES EXPLAIN (V13: inventario, cartera, historial, auditoría y leche) ---
        $planes = [
            'ix_movimientos_inventario_insumo_id_fecha_id' => DB::select('EXPLAIN SELECT * FROM movimientos_inventario WHERE insumo_id = ? ORDER BY fecha, id', [$insumo->id]),
            'ix_pagos_facturas_factura_id_fecha_id' => DB::select('EXPLAIN SELECT * FROM pagos_facturas WHERE factura_id = ? ORDER BY fecha, id', [$f2->id]),
            'ix_historial_lotes_animal_id_fecha_ingreso' => DB::select('EXPLAIN SELECT * FROM historial_lotes WHERE animal_id = ? AND fecha_salida IS NULL', [$vaca->id]),
            'ix_auditorias_modulo_created_at' => DB::select("EXPLAIN SELECT * FROM auditorias WHERE modulo = 'FACTURACION' ORDER BY created_at DESC, id DESC LIMIT 20"),
            'ix_detalles_facturas_entrega_leche_id_aplicado' => DB::select('EXPLAIN SELECT * FROM detalles_facturas WHERE entrega_leche_id = ? AND aplicado = 1', [$entrega->id]),
        ];

        foreach ($planes as $indice => $filas) {
            $this->assertNotEmpty($filas, "EXPLAIN vacío para $indice");
            $plan = implode(' ', (array) $filas[0]);
            $this->assertStringContainsString($indice, $plan, "Se esperaba uso del índice $indice en EXPLAIN.");
        }
    }
}
