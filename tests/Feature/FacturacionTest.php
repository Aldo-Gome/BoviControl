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
}
