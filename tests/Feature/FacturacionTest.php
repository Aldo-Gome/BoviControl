<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class FacturacionTest extends TestCase
{
    private const API = '/api/v1/facturacion';

    private int $l;

    private int $und;

    private int $kg;

    private int $vaca;

    private int $novillo;

    private int $entrega;

    protected function setUp(): void
    {
        parent::setUp();
        config(['bovicontrol.facturacion.leche_directa' => true]);
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());

        $this->l = DB::table('unidades_medida')->where('codigo', 'L')->sole()->id;
        $this->und = DB::table('unidades_medida')->where('codigo', 'UND')->sole()->id;
        $this->kg = DB::table('unidades_medida')->where('codigo', 'KG')->sole()->id;

        $datos = [
            'raza_id' => DB::table('razas')->insertGetId(['nombre' => 'Brahman']),
            'categoria_animal_id' => DB::table('categorias_animales')->insertGetId(['nombre' => 'General']),
            'proposito_productivo_id' => DB::table('propositos_productivos')->insertGetId(['nombre' => 'Mixto']),
        ];
        $this->vaca = DB::table('animales')->insertGetId(['arete' => 'FAC-H1', 'sexo' => 'H'] + $datos);
        $this->novillo = DB::table('animales')->insertGetId(['arete' => 'FAC-M1', 'sexo' => 'M'] + $datos);
        $lote = DB::table('lotes')->insertGetId(['nombre' => 'Lote Leche', 'capacidad' => 5, 'tipo' => 'POTRERO']);

        $this->entrega = DB::table('entregas_leche')->insertGetId([
            'fecha' => '2026-12-13',
            'lote_id' => $lote,
            'turno' => 'AM',
            'estado' => 'CONFIRMADA',
            'clave_confirmacion' => (string) Str::uuid(),
        ]);
        DB::table('detalles_entregas_leche')->insert([
            'entrega_leche_id' => $this->entrega,
            'animal_id' => $this->vaca,
            'litros_producidos' => '25.000000',
        ]);
    }

    private function ingresar(string $rol = 'facturador', bool $api = true): User
    {
        Auth::forgetGuards();
        $clave = Str::random(24);
        $actor = User::factory()->create([
            'rol_id' => Rol::where('codigo', $rol)->sole()->id,
            'password' => $clave,
        ]);
        $credenciales = ['username' => $actor->username, 'password' => $clave];
        if ($api) {
            $this->withToken($this->postJson('/api/v1/login', $credenciales)->assertOk()->json('data.token'));
        } else {
            $this->flushHeaders();
            $this->post('/login', $credenciales)->assertRedirect('/inicio');
        }

        return $actor;
    }

    public function test_entrega_semanal_excluye_el_sabado_de_cierre_y_se_factura_y_cobra_en_su_fecha(): void
    {
        config(['bovicontrol.facturacion.leche_directa' => false]);
        $sabado = now('America/Tegucigalpa')->setDate(2026, 12, 19)->setTime(9, 0);
        $this->travelTo($sabado);
        $this->ingresar('administrador');
        $lote = DB::table('entregas_leche')->where('id', $this->entrega)->value('lote_id');
        DB::table('entregas_leche')->where('id', $this->entrega)->update(['fecha' => '2026-12-12']);
        $this->ordenoSemanal($lote, '2026-12-11', '100');
        $this->ordenoSemanal($lote, '2026-12-18', '10');
        $this->ordenoSemanal($lote, '2026-12-19', '100');
        $ruta = self::API.'/leche/entregas-semanales';
        $datos = ['fecha_cierre' => '2026-12-19'];
        $this->postJson($ruta, $datos + ['litros_entregados' => '35.000001'])->assertConflict();
        $this->assertDatabaseCount('entregas_semanales_leche', 0);
        $entrega = $this->postJson($ruta, $datos + ['litros_entregados' => '30'])
            ->assertCreated()->assertJsonPath('data.desde', '2026-12-12')->assertJsonPath('data.hasta', '2026-12-18')
            ->assertJsonPath('data.ordenos.0.fecha', '2026-12-12')->assertJsonPath('data.ordenos.1.fecha', '2026-12-18')
            ->assertJsonPath('data.ordenos.1.litros', '5.000000');
        $url = $entrega->headers->get('Location');
        $this->getJson($url)->assertOk();
        $this->getJson($ruta)->assertJsonPath('meta.total', 1);
        $this->postJson($ruta, $datos + ['litros_entregados' => '1'])->assertConflict();
        $this->postJson("/api/v1/entregas-leche/$this->entrega/anular", ['motivo' => 'Prueba'])->assertConflict();
        $facturar = $this->catalogosSemanales();

        $this->postJson(self::API.'/ganado/facturas', [
            'detalles' => [['producto_id' => $facturar['producto_id'], 'entrega_leche_id' => $this->entrega, 'cantidad' => '1']],
        ] + $facturar)->assertConflict();
        $factura = $this->postJson("$url/facturas", $facturar)->assertCreated();
        $id = $factura->json('data.id');
        $factura->assertJsonPath('data.entrega_semanal_leche_id', $entrega->json('data.id'));
        $this->postJson("$url/facturas", $facturar)->assertConflict();
        $this->getJson(self::API.'/ganado/facturas')->assertJsonPath('meta.total', 0);

        $emitir = ['clave_emision' => (string) Str::uuid()];
        $this->travelTo($sabado->copy()->addDay());
        $this->ingresar('administrador');
        $this->postJson(self::API."/facturas/$id/emitir", $emitir)->assertConflict();
        $this->travelTo($sabado);
        $this->ingresar('administrador');
        $this->postJson(self::API."/facturas/$id/emitir", $emitir)->assertOk()->assertJsonPath('data.total', '540.00');
        $this->assertSame('30.000000', (string) DB::table('detalles_facturas')->where('factura_id', $id)->where('aplicado', 1)->sum('cantidad'));
        $metodo = $this->postJson(self::API.'/metodos-pago', ['codigo' => 'SEM-CASH', 'nombre' => 'Efectivo'])->assertCreated()->json('data.id');
        $cobro = ['metodo_pago_id' => $metodo, 'monto' => '540', 'clave_operacion' => (string) Str::uuid()];
        $this->travelTo($sabado->copy()->addDay());
        $this->ingresar('administrador');
        $this->postJson(self::API."/facturas/$id/pagos", $cobro)->assertConflict();
        $this->travelTo($sabado);
        $this->ingresar('administrador');
        $this->postJson(self::API."/facturas/$id/pagos", $cobro)->assertCreated();
        $this->postJson(self::API."/facturas/$id/pagos", $cobro)->assertCreated();
        $this->assertDatabaseCount('pagos_facturas', 1);
    }

    public function test_blade_separa_entrega_semanal_y_venta_de_ganado(): void
    {
        config(['bovicontrol.facturacion.leche_directa' => false]);
        $this->ingresar('facturador', false);
        $this->travelTo(now('America/Tegucigalpa')->setDate(2026, 12, 19)->setTime(9, 0));
        $this->get('/facturacion')->assertOk()->assertSee('Venta de leche')->assertSee('Venta de ganado');
        $this->get('/facturacion/ganado')->assertOk()->assertSee('Nueva venta de ganado');
        $this->get('/facturacion/leche')->assertOk()->assertSee('Registrar entrega semanal');
        $this->post('/facturacion/leche', ['fecha_cierre' => '2026-12-19', 'litros_entregados' => '10'])
            ->assertSessionHasNoErrors();
        $id = DB::table('entregas_semanales_leche')->value('id');
        $url = "/facturacion/leche/$id";
        $this->get($url)->assertOk()->assertSee('10.000000 L entregados')->assertSee('Crear borrador de leche');
        $this->post("$url/facturas", $this->catalogosSemanales())->assertSessionHasNoErrors();
        $factura = DB::table('facturas')->where('entrega_semanal_leche_id', $id)->sole();
        $this->get("/facturacion/facturas/$factura->id")->assertOk()->assertSee('Entrega semanal del 2026-12-19');
        $this->get("/facturacion/facturas/$factura->id/editar")->assertConflict();
    }

    private function ordenoSemanal(int $lote, string $fecha, string $litros): void
    {
        $id = DB::table('entregas_leche')->insertGetId([
            'lote_id' => $lote, 'fecha' => $fecha, 'turno' => 'AM', 'estado' => 'CONFIRMADA',
            'clave_confirmacion' => (string) Str::uuid(),
        ]);
        DB::table('detalles_entregas_leche')->insert([
            'entrega_leche_id' => $id, 'animal_id' => $this->vaca, 'litros_producidos' => $litros,
        ]);
    }

    private function catalogosSemanales(): array
    {
        return [
            'cliente_id' => DB::table('clientes')->insertGetId(['nombre' => 'Comprador semanal']),
            'serie_facturacion_id' => DB::table('series_facturacion')->insertGetId(['prefijo' => 'SEM']),
            'producto_id' => DB::table('productos')->insertGetId([
                'codigo' => 'LECHE-SEM', 'nombre' => 'Leche de la semana', 'tipo' => 'LECHE',
                'unidad_medida_id' => $this->l, 'precio' => '18.0000',
            ]),
        ];
    }

    public function test_permisos_de_facturacion_en_blade_y_api(): void
    {
        $this->get('/facturacion')->assertRedirect('/');
        $this->getJson(self::API.'/facturas')->assertUnauthorized();

        $this->ingresar('operador', false);
        $this->get('/facturacion')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');

        $this->ingresar('operador', true);
        $this->getJson(self::API.'/facturas')->assertForbidden();
        $this->postJson(self::API.'/clientes', ['nombre' => 'Cliente'])->assertForbidden();

        // Facturador opera clientes y borradores, pero no administra productos/series/métodos
        $this->ingresar('facturador', true);
        $this->getJson(self::API.'/facturas')->assertOk();
        $this->postJson(self::API.'/clientes', ['nombre' => 'Cliente Finca'])->assertCreated();
        $this->postJson(self::API.'/productos', [
            'codigo' => 'LCH-1', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->l, 'precio' => '18.0000',
        ])->assertForbidden();
        $this->postJson(self::API.'/series', ['prefijo' => 'FAC'])->assertForbidden();
        $this->postJson(self::API.'/metodos-pago', ['codigo' => 'EFECTIVO', 'nombre' => 'Efectivo'])->assertForbidden();
    }

    public function test_catalogos_y_calculo_decimal_exacto_de_borradores_en_api(): void
    {
        $this->ingresar('administrador', true);

        // Reglas de unidad en productos
        $this->postJson(self::API.'/productos', [
            'codigo' => 'ERR-L', 'nombre' => 'Leche mal', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->kg, 'precio' => '18',
        ])->assertStatus(422)->assertJsonValidationErrors(['unidad_medida_id']);

        $prodLeche = $this->postJson(self::API.'/productos', [
            'codigo' => 'LCH-01', 'nombre' => 'Leche fresca', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->l, 'precio' => '18.0000',
        ])->assertCreated()->json('data.id');

        $prodGanadoUnd = $this->postJson(self::API.'/productos', [
            'codigo' => 'GAN-UND', 'nombre' => 'Novillo en pie', 'tipo' => 'GANADO', 'unidad_medida_id' => $this->und, 'precio' => '15000.0000',
        ])->assertCreated()->json('data.id');

        $serie = $this->postJson(self::API.'/series', ['prefijo' => 'FAC'])->assertCreated()->json('data.id');
        $this->postJson(self::API.'/metodos-pago', ['codigo' => 'EFECTIVO', 'nombre' => 'Efectivo'])->assertCreated();
        $cliente = $this->postJson(self::API.'/clientes', ['nombre' => 'Lácteos del Valle', 'rtn' => '08011999000111'])
            ->assertCreated()->json('data.id');

        // Ejemplo numérico de §2.6: 12.500000 L x 18.0000, desc 5.00, tasa 0.100000 => subtotal 225.00, imp 22.00, total 242.00
        $factura = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie,
            'cliente_id' => $cliente,
            'detalles' => [[
                'producto_id' => $prodLeche,
                'entrega_leche_id' => $this->entrega,
                'cantidad' => '12.500000',
                'descuento' => '5.00',
                'tasa_impuesto' => '0.100000',
            ]],
        ])->assertCreated();

        $factura->assertJsonPath('data.estado', 'BORRADOR')
            ->assertJsonPath('data.moneda', 'HNL')
            ->assertJsonPath('data.subtotal', '225.00')
            ->assertJsonPath('data.descuento', '5.00')
            ->assertJsonPath('data.impuesto', '22.00')
            ->assertJsonPath('data.total', '242.00');

        $facturaId = $factura->json('data.id');

        // Producto ya usado no puede cambiar de tipo ni unidad
        $this->patchJson(self::API."/productos/$prodLeche", ['unidad_medida_id' => $this->kg])->assertStatus(409);

        // Serie usada (simulando correlativo_actual = 1) no permite cambiar prefijo
        DB::table('series_facturacion')->where('id', $serie)->update(['correlativo_actual' => 1]);
        $this->patchJson(self::API."/series/$serie", ['prefijo' => 'OTRA'])->assertStatus(409);

        // Rechazos de líneas: leche supera disponible, ganado UND != 1, animal repetido
        $this->putJson(self::API."/facturas/$facturaId", [
            'serie_facturacion_id' => $serie,
            'cliente_id' => $cliente,
            'detalles' => [[
                'producto_id' => $prodLeche,
                'entrega_leche_id' => $this->entrega,
                'cantidad' => '30.000000',
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['detalles.0.cantidad']);

        $this->putJson(self::API."/facturas/$facturaId", [
            'serie_facturacion_id' => $serie,
            'cliente_id' => $cliente,
            'detalles' => [[
                'producto_id' => $prodGanadoUnd,
                'animal_id' => $this->novillo,
                'cantidad' => '2',
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['detalles.0.cantidad']);

        // Editar combinando leche y ganado UND válido
        $this->putJson(self::API."/facturas/$facturaId", [
            'serie_facturacion_id' => $serie,
            'cliente_id' => $cliente,
            'detalles' => [
                ['producto_id' => $prodLeche, 'entrega_leche_id' => $this->entrega, 'cantidad' => '10.000000'],
                ['producto_id' => $prodGanadoUnd, 'animal_id' => $this->novillo, 'cantidad' => '1'],
            ],
        ])->assertOk()->assertJsonPath('data.total', '15180.00')->assertJsonCount(2, 'data.detalles');
    }

    public function test_flujo_blade_y_rollback_de_auditoria(): void
    {
        $this->ingresar('administrador', false);

        $this->get('/inicio')->assertOk()->assertSee('Facturación');
        $this->post('/facturacion/clientes', ['nombre' => 'Cliente Blade'])->assertRedirect('/facturacion/clientes');
        $this->post('/facturacion/productos', [
            'codigo' => 'LCH-B', 'nombre' => 'Leche Blade', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->l, 'precio' => '20.0000',
        ])->assertRedirect('/facturacion/catalogos');
        $this->post('/facturacion/series', ['prefijo' => 'BLD'])->assertRedirect('/facturacion/catalogos');

        $clienteId = DB::table('clientes')->value('id');
        $prodId = DB::table('productos')->value('id');
        $serieId = DB::table('series_facturacion')->value('id');

        $this->post('/facturacion/facturas', [
            'serie_facturacion_id' => $serieId,
            'cliente_id' => $clienteId,
            'detalles' => [[
                'producto_id' => $prodId,
                'entrega_leche_id' => $this->entrega,
                'cantidad' => '5.000000',
            ]],
        ])->assertRedirect();

        $facturaId = DB::table('facturas')->value('id');
        $this->get("/facturacion/facturas/$facturaId")->assertOk()->assertSee('HNL 100.00');

        $this->instance(Auditoria::class, new class extends Auditoria
        {
            public function registrar(string $modulo, string $accion, ?User $actor, ?string $tabla, ?int $registro, ?array $antes, ?array $despues): void
            {
                if ($modulo === 'FACTURACION' && $accion === 'EDITAR_BORRADOR') {
                    throw new RuntimeException('Fallo simulado.');
                }
                parent::registrar($modulo, $accion, $actor, $tabla, $registro, $antes, $despues);
            }
        });

        $this->put("/facturacion/facturas/$facturaId", [
            'serie_facturacion_id' => $serieId,
            'cliente_id' => $clienteId,
            'detalles' => [[
                'producto_id' => $prodId,
                'entrega_leche_id' => $this->entrega,
                'cantidad' => '8.000000',
            ]],
        ])->assertStatus(500);

        $this->assertSame('100.00', DB::table('facturas')->where('id', $facturaId)->value('total'));
    }

    public function test_emision_v09_leche_parcial_y_competencia_por_ultimos_litros(): void
    {
        $this->ingresar('administrador', true);
        $lote = DB::table('lotes')->value('id');
        $entregaA = DB::table('entregas_leche')->insertGetId([
            'fecha' => '2026-12-14', 'lote_id' => $lote, 'turno' => 'AM',
            'estado' => 'CONFIRMADA', 'clave_confirmacion' => (string) Str::uuid(),
        ]);
        $entregaB = DB::table('entregas_leche')->insertGetId([
            'fecha' => '2026-12-14', 'lote_id' => $lote, 'turno' => 'PM',
            'estado' => 'CONFIRMADA', 'clave_confirmacion' => (string) Str::uuid(),
        ]);
        DB::table('detalles_entregas_leche')->insert([
            ['entrega_leche_id' => $entregaA, 'animal_id' => $this->vaca, 'litros_producidos' => '30.000000'],
            ['entrega_leche_id' => $entregaB, 'animal_id' => $this->vaca, 'litros_producidos' => '25.000000'],
        ]);

        $prod = $this->postJson(self::API.'/productos', [
            'codigo' => 'LCH-V09', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->l, 'precio' => '18.0000',
        ])->assertCreated()->json('data.id');
        $serie = $this->postJson(self::API.'/series', ['prefijo' => 'V09'])->assertCreated()->json('data.id');
        $cliente = $this->postJson(self::API.'/clientes', ['nombre' => 'Cliente V09'])->assertCreated()->json('data.id');

        $f1 = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [
                ['producto_id' => $prod, 'entrega_leche_id' => $entregaA, 'cantidad' => '20.000000'],
                ['producto_id' => $prod, 'entrega_leche_id' => $entregaB, 'cantidad' => '10.000000'],
            ],
        ])->assertCreated()->json('data.id');

        // Borrador competidor creado antes de emitir f1 (borrador no reserva litros)
        $f2 = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [
                ['producto_id' => $prod, 'entrega_leche_id' => $entregaA, 'cantidad' => '15.000000'],
            ],
        ])->assertCreated()->json('data.id');

        // Emitir f1 deja 10 L en A y 15 L en B
        $this->postJson(self::API."/facturas/$f1/emitir", ['clave_emision' => (string) Str::uuid()])
            ->assertOk()
            ->assertJsonPath('data.estado', 'EMITIDA')
            ->assertJsonPath('data.numero_factura', 'V09-00000001');

        $this->getJson("/api/v1/entregas-leche/$entregaA")
            ->assertOk()->assertJsonPath('data.litros_disponibles', '10.000000');
        $this->getJson("/api/v1/entregas-leche/$entregaB")
            ->assertOk()->assertJsonPath('data.litros_disponibles', '15.000000');

        // Emitir f2 falla con 409 porque solo quedan 10 L en A
        $this->postJson(self::API."/facturas/$f2/emitir", ['clave_emision' => (string) Str::uuid()])
            ->assertStatus(409);
    }

    public function test_emision_v10_venta_ganado_y_v11_idempotencia_y_rollback(): void
    {
        $this->ingresar('administrador', true);
        $lote = DB::table('lotes')->value('id');
        $intervaloId = DB::table('historial_lotes')->insertGetId([
            'animal_id' => $this->novillo, 'lote_id' => $lote, 'fecha_ingreso' => '2026-12-13 10:00:00.000000',
        ]);

        $prodUnd = $this->postJson(self::API.'/productos', [
            'codigo' => 'GAN-U', 'nombre' => 'Por cabeza', 'tipo' => 'GANADO', 'unidad_medida_id' => $this->und, 'precio' => '15000.0000',
        ])->assertCreated()->json('data.id');
        $prodKg = $this->postJson(self::API.'/productos', [
            'codigo' => 'GAN-K', 'nombre' => 'Por peso', 'tipo' => 'GANADO', 'unidad_medida_id' => $this->kg, 'precio' => '80.0000',
        ])->assertCreated()->json('data.id');
        $serie = $this->postJson(self::API.'/series', ['prefijo' => 'FAC'])->assertCreated()->json('data.id');
        $cliente = $this->postJson(self::API.'/clientes', ['nombre' => 'Ganadera Sur', 'rtn' => '08011999123456'])
            ->assertCreated()->json('data.id');

        // Factura vacía rechazada al emitir (409)
        $vacia = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente, 'detalles' => [],
        ])->assertCreated()->json('data.id');
        $this->postJson(self::API."/facturas/$vacia/emitir", ['clave_emision' => (string) Str::uuid()])->assertStatus(409);

        // Factura con ganado UND y KG
        $f1 = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [
                ['producto_id' => $prodUnd, 'animal_id' => $this->novillo, 'cantidad' => '1'],
                ['producto_id' => $prodKg, 'animal_id' => $this->vaca, 'cantidad' => '420.500000'],
            ],
        ])->assertCreated()->json('data.id');

        // Borrador competidor por el mismo novillo antes de emitir f1
        $f2 = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prodUnd, 'animal_id' => $this->novillo, 'cantidad' => '1']],
        ])->assertCreated()->json('data.id');

        $clave = (string) Str::uuid();
        $this->postJson(self::API."/facturas/$f1/emitir", ['clave_emision' => $clave])
            ->assertOk()
            ->assertJsonPath('data.numero_factura', 'FAC-00000001')
            ->assertJsonPath('data.cliente_nombre', 'Ganadera Sur')
            ->assertJsonPath('data.detalles.0.aplicado', true);

        // Animal vendido y ubicación cerrada
        $this->assertSame('VENDIDO', DB::table('animales')->where('id', $this->novillo)->value('estado'));
        $this->assertSame('VENDIDO', DB::table('animales')->where('id', $this->vaca)->value('estado'));
        $this->assertNotNull(DB::table('historial_lotes')->where('id', $intervaloId)->value('fecha_salida'));
        $this->assertSame($intervaloId, DB::table('detalles_facturas')->where('factura_id', $f1)->where('animal_id', $this->novillo)->value('historial_lote_venta_id'));

        // Editar cliente no altera el nombre congelado en la factura emitida
        $this->patchJson(self::API."/clientes/$cliente", ['nombre' => 'Otro Nombre'])->assertOk();
        $this->getJson(self::API."/facturas/$f1")->assertOk()->assertJsonPath('data.cliente_nombre', 'Ganadera Sur');

        // V10: no se puede emitir otra factura para el novillo ya vendido
        $this->postJson(self::API."/facturas/$f2/emitir", ['clave_emision' => (string) Str::uuid()])->assertStatus(409);

        // V11: reintento idempotente con la misma clave devuelve 200 sin avanzar serie
        $this->postJson(self::API."/facturas/$f1/emitir", ['clave_emision' => $clave])
            ->assertOk()->assertJsonPath('data.numero_factura', 'FAC-00000001');
        $this->assertSame(1, DB::table('series_facturacion')->where('id', $serie)->value('correlativo_actual'));
    }

    public function test_fallo_de_auditoria_revierte_emision(): void
    {
        $this->ingresar('administrador', true);
        $prodUnd = $this->postJson(self::API.'/productos', [
            'codigo' => 'GAN-RB', 'nombre' => 'Por cabeza', 'tipo' => 'GANADO', 'unidad_medida_id' => $this->und, 'precio' => '15000.0000',
        ])->assertCreated()->json('data.id');
        $serie = $this->postJson(self::API.'/series', ['prefijo' => 'RBF'])->assertCreated()->json('data.id');
        $cliente = $this->postJson(self::API.'/clientes', ['nombre' => 'Cliente RB'])->assertCreated()->json('data.id');

        $f3 = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prodUnd, 'animal_id' => $this->novillo, 'cantidad' => '1']],
        ])->assertCreated()->json('data.id');

        $this->instance(Auditoria::class, new class extends Auditoria
        {
            public function registrar(string $modulo, string $accion, ?User $actor, ?string $tabla, ?int $registro, ?array $antes, ?array $despues): void
            {
                if ($modulo === 'FACTURACION' && $accion === 'EMITIR') {
                    throw new RuntimeException('Fallo simulado de emisión.');
                }
                parent::registrar($modulo, $accion, $actor, $tabla, $registro, $antes, $despues);
            }
        });

        $this->postJson(self::API."/facturas/$f3/emitir", ['clave_emision' => (string) Str::uuid()])->assertStatus(500);
        $this->assertSame('BORRADOR', DB::table('facturas')->where('id', $f3)->value('estado'));
        $this->assertSame(0, DB::table('series_facturacion')->where('id', $serie)->value('correlativo_actual'));
        $this->assertSame('ACTIVO', DB::table('animales')->where('id', $this->novillo)->value('estado'));
    }

    public function test_emision_en_blade(): void
    {
        $this->ingresar('administrador', false);
        $cliente = DB::table('clientes')->insertGetId(['nombre' => 'Cliente Web']);
        $serie = DB::table('series_facturacion')->insertGetId(['prefijo' => 'WEB']);
        $prod = DB::table('productos')->insertGetId([
            'codigo' => 'LCH-W', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->l, 'precio' => '20.0000',
        ]);
        $this->post('/facturacion/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prod, 'entrega_leche_id' => $this->entrega, 'cantidad' => '5.000000']],
        ])->assertRedirect();
        $id = DB::table('facturas')->value('id');
        $this->post("/facturacion/facturas/$id/emitir", ['clave_emision' => (string) Str::uuid()])
            ->assertRedirect("/facturacion/facturas/$id");
        $this->get("/facturacion/facturas/$id")->assertOk()->assertSee('Emitida')->assertSee('WEB-00000001');
    }

    public function test_v12_pagos_parciales_sobrepago_reverso_y_anulacion_con_cobro_neto_positivo(): void
    {
        $this->ingresar('administrador', true);
        $prod = $this->postJson(self::API.'/productos', [
            'codigo' => 'LCH-V12', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->l, 'precio' => '18.0000',
        ])->assertCreated()->json('data.id');
        $serie = $this->postJson(self::API.'/series', ['prefijo' => 'V12'])->assertCreated()->json('data.id');
        $metodo = $this->postJson(self::API.'/metodos-pago', ['codigo' => 'EF', 'nombre' => 'Efectivo'])->assertCreated()->json('data.id');
        $cliente = $this->postJson(self::API.'/clientes', ['nombre' => 'Cliente V12'])->assertCreated()->json('data.id');

        $f = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [[
                'producto_id' => $prod, 'entrega_leche_id' => $this->entrega,
                'cantidad' => '12.500000', 'descuento' => '5.00', 'tasa_impuesto' => '0.100000',
            ]],
        ])->assertCreated()->json('data.id');

        $this->postJson(self::API."/facturas/$f/emitir", ['clave_emision' => (string) Str::uuid()])
            ->assertOk()
            ->assertJsonPath('data.total', '242.00')
            ->assertJsonPath('data.estado_pago', 'PENDIENTE')
            ->assertJsonPath('data.saldo_pendiente', '242.00');

        // Cobro parcial de 100.00
        $clavePago = (string) Str::uuid();
        $pagoId = $this->postJson(self::API."/facturas/$f/pagos", [
            'metodo_pago_id' => $metodo, 'monto' => '100.00', 'referencia' => 'REC-01', 'clave_operacion' => $clavePago,
        ])->assertCreated()->json('data.id');

        // Idempotencia de cobro
        $this->postJson(self::API."/facturas/$f/pagos", [
            'metodo_pago_id' => $metodo, 'monto' => '100.00', 'referencia' => 'REC-01', 'clave_operacion' => $clavePago,
        ])->assertCreated()->assertJsonPath('data.id', $pagoId);

        $this->getJson(self::API."/facturas/$f")
            ->assertOk()
            ->assertJsonPath('data.estado_pago', 'PARCIAL')
            ->assertJsonPath('data.cobros_netos', '100.00')
            ->assertJsonPath('data.saldo_pendiente', '142.00');

        // Sobrepago -> 409
        $this->postJson(self::API."/facturas/$f/pagos", [
            'metodo_pago_id' => $metodo, 'monto' => '142.01', 'clave_operacion' => (string) Str::uuid(),
        ])->assertStatus(409);

        // Anular factura con cobro neto positivo -> 409
        $this->postJson(self::API."/facturas/$f/anular", ['motivo' => 'Intento con saldo'])->assertStatus(409);

        // Facturador no puede revertir pago
        $this->ingresar('facturador', true);
        $this->postJson(self::API."/facturas/$f/pagos/$pagoId/reversos", [
            'motivo' => 'Sin permiso', 'clave_operacion' => (string) Str::uuid(),
        ])->assertForbidden();

        // Administrador revierte el cobro
        $this->ingresar('administrador', true);
        $this->postJson(self::API."/facturas/$f/pagos/$pagoId/reversos", [
            'motivo' => 'Cheque devuelto', 'referencia' => 'NC-01', 'clave_operacion' => (string) Str::uuid(),
        ])->assertCreated()->assertJsonPath('data.tipo', 'REVERSO')->assertJsonPath('data.monto', '100.00');

        // Reverso repetido -> 409
        $this->postJson(self::API."/facturas/$f/pagos/$pagoId/reversos", [
            'motivo' => 'Repetido', 'clave_operacion' => (string) Str::uuid(),
        ])->assertStatus(409);

        // Con cobro neto cero, anular factura emitida libera los litros de leche
        $this->postJson(self::API."/facturas/$f/anular", ['motivo' => 'Anulación autorizada'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'ANULADA')
            ->assertJsonPath('data.numero_factura', 'V12-00000001');

        $this->getJson("/api/v1/entregas-leche/{$this->entrega}")
            ->assertOk()->assertJsonPath('data.litros_disponibles', '25.000000');
    }

    public function test_v10_anulacion_con_retorno_fisico_y_reventa_con_nuevo_numero(): void
    {
        $this->ingresar('administrador', true);
        $loteRetorno = DB::table('lotes')->insertGetId(['nombre' => 'Potrero Retorno', 'capacidad' => 2, 'tipo' => 'POTRERO']);
        $prod = $this->postJson(self::API.'/productos', [
            'codigo' => 'GAN-V10', 'nombre' => 'Novillo', 'tipo' => 'GANADO', 'unidad_medida_id' => $this->und, 'precio' => '15000.0000',
        ])->assertCreated()->json('data.id');
        $serie = $this->postJson(self::API.'/series', ['prefijo' => 'V10'])->assertCreated()->json('data.id');
        $cliente = $this->postJson(self::API.'/clientes', ['nombre' => 'Cliente V10'])->assertCreated()->json('data.id');

        $f1 = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prod, 'animal_id' => $this->novillo, 'cantidad' => '1']],
        ])->assertCreated()->json('data.id');
        $this->postJson(self::API."/facturas/$f1/emitir", ['clave_emision' => (string) Str::uuid()])
            ->assertOk()->assertJsonPath('data.numero_factura', 'V10-00000001');

        // Anular con retorno físico a loteRetorno
        $this->postJson(self::API."/facturas/$f1/anular", [
            'motivo' => 'Desistimiento', 'lote_retorno_id' => $loteRetorno,
        ])->assertOk()->assertJsonPath('data.estado', 'ANULADA');

        $this->assertSame('ACTIVO', DB::table('animales')->where('id', $this->novillo)->value('estado'));
        $this->assertSame($loteRetorno, DB::table('historial_lotes')->where('animal_id', $this->novillo)->whereNull('fecha_salida')->value('lote_id'));

        // Reventa del mismo animal con nuevo comprobante
        $f2 = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prod, 'animal_id' => $this->novillo, 'cantidad' => '1']],
        ])->assertCreated()->json('data.id');
        $this->postJson(self::API."/facturas/$f2/emitir", ['clave_emision' => (string) Str::uuid()])
            ->assertOk()->assertJsonPath('data.numero_factura', 'V10-00000002');
        $this->assertSame('VENDIDO', DB::table('animales')->where('id', $this->novillo)->value('estado'));
    }

    public function test_cobros_y_anulacion_en_blade_y_rollback(): void
    {
        $this->ingresar('administrador', false);
        $cliente = DB::table('clientes')->insertGetId(['nombre' => 'Cliente Blade']);
        $serie = DB::table('series_facturacion')->insertGetId(['prefijo' => 'BLC']);
        $metodo = DB::table('metodos_pago')->insertGetId(['codigo' => 'TRF', 'nombre' => 'Transferencia']);
        $prod = DB::table('productos')->insertGetId([
            'codigo' => 'LCH-C', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $this->l, 'precio' => '20.0000',
        ]);

        // Anular borrador en Blade sin numeración
        $this->post('/facturacion/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prod, 'entrega_leche_id' => $this->entrega, 'cantidad' => '2.000000']],
        ])->assertRedirect();
        $bId = DB::table('facturas')->value('id');
        $this->post("/facturacion/facturas/$bId/anular", ['motivo' => 'Descartado'])->assertRedirect("/facturacion/facturas/$bId");
        $this->assertNull(DB::table('facturas')->where('id', $bId)->value('numero_factura'));

        // Emitir, cobrar y revertir en Blade
        $this->post('/facturacion/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prod, 'entrega_leche_id' => $this->entrega, 'cantidad' => '5.000000']],
        ])->assertRedirect();
        $fId = DB::table('facturas')->max('id');
        $this->post("/facturacion/facturas/$fId/emitir", ['clave_emision' => (string) Str::uuid()])->assertRedirect("/facturacion/facturas/$fId");
        $this->post("/facturacion/facturas/$fId/pagos", [
            'metodo_pago_id' => $metodo, 'monto' => '40.00', 'clave_operacion' => (string) Str::uuid(),
        ])->assertRedirect("/facturacion/facturas/$fId");
        $pagoId = DB::table('pagos_facturas')->where('factura_id', $fId)->value('id');
        $this->post("/facturacion/facturas/$fId/pagos/$pagoId/reversos", [
            'motivo' => 'Reverso web', 'clave_operacion' => (string) Str::uuid(),
        ])->assertRedirect("/facturacion/facturas/$fId");
        $this->get("/facturacion/facturas/$fId")->assertOk()->assertSee('REVERSO')->assertSee('Reverso web');
    }

    public function test_fallo_de_auditoria_revierte_anulacion_de_factura_emitida(): void
    {
        $this->ingresar('administrador', true);
        $prod = $this->postJson(self::API.'/productos', [
            'codigo' => 'GAN-RBA', 'nombre' => 'Novillo', 'tipo' => 'GANADO', 'unidad_medida_id' => $this->und, 'precio' => '15000.0000',
        ])->assertCreated()->json('data.id');
        $serie = $this->postJson(self::API.'/series', ['prefijo' => 'RBA'])->assertCreated()->json('data.id');
        $cliente = $this->postJson(self::API.'/clientes', ['nombre' => 'Cliente RBA'])->assertCreated()->json('data.id');

        $fId = $this->postJson(self::API.'/facturas', [
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente,
            'detalles' => [['producto_id' => $prod, 'animal_id' => $this->novillo, 'cantidad' => '1']],
        ])->assertCreated()->json('data.id');
        $this->postJson(self::API."/facturas/$fId/emitir", ['clave_emision' => (string) Str::uuid()])->assertOk();

        $this->instance(Auditoria::class, new class extends Auditoria
        {
            public function registrar(string $modulo, string $accion, ?User $actor, ?string $tabla, ?int $registro, ?array $antes, ?array $despues): void
            {
                if ($modulo === 'FACTURACION' && $accion === 'ANULAR') {
                    throw new RuntimeException('Fallo simulado de anulación.');
                }
                parent::registrar($modulo, $accion, $actor, $tabla, $registro, $antes, $despues);
            }
        });

        $this->postJson(self::API."/facturas/$fId/anular", ['motivo' => 'Rollback'])->assertStatus(500);
        $this->assertSame('EMITIDA', DB::table('facturas')->where('id', $fId)->value('estado'));
        $this->assertSame(1, DB::table('detalles_facturas')->where('factura_id', $fId)->value('aplicado'));
        $this->assertSame('VENDIDO', DB::table('animales')->where('id', $this->novillo)->value('estado'));
    }
}
