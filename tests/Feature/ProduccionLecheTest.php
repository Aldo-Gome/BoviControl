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

class ProduccionLecheTest extends TestCase
{
    private const API = '/api/v1/entregas-leche';

    private int $vaca1;

    private int $vaca2;

    private int $macho;

    private int $loteA;

    private int $loteB;

    private int $raza;

    private int $categoria;

    private int $proposito;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());

        $this->raza = DB::table('razas')->insertGetId(['nombre' => 'Holstein']);
        $this->categoria = DB::table('categorias_animales')->insertGetId(['nombre' => 'Vaca']);
        $this->proposito = DB::table('propositos_productivos')->insertGetId(['nombre' => 'Lechero']);

        $base = [
            'raza_id' => $this->raza,
            'categoria_animal_id' => $this->categoria,
            'proposito_productivo_id' => $this->proposito,
            'fecha_nacimiento' => '2022-01-10',
        ];
        $this->vaca1 = DB::table('animales')->insertGetId(['arete' => 'LCH-01', 'alias' => 'Estrella', 'sexo' => 'H'] + $base);
        $this->vaca2 = DB::table('animales')->insertGetId(['arete' => 'LCH-02', 'alias' => 'Luna', 'sexo' => 'H'] + $base);
        $this->macho = DB::table('animales')->insertGetId(['arete' => 'LCH-M1', 'sexo' => 'M'] + $base);

        $this->loteA = DB::table('lotes')->insertGetId(['nombre' => 'Potrero Norte', 'capacidad' => 10, 'tipo' => 'POTRERO']);
        $this->loteB = DB::table('lotes')->insertGetId(['nombre' => 'Potrero Sur', 'capacidad' => 10, 'tipo' => 'POTRERO']);

        // 2026-12-13 AM corte = 05:00:00 Tegucigalpa = 11:00:00 UTC
        // 2026-12-13 PM corte = 15:00:00 Tegucigalpa = 21:00:00 UTC
        DB::table('historial_lotes')->insert([
            [
                'animal_id' => $this->vaca1,
                'lote_id' => $this->loteA,
                'fecha_ingreso' => '2026-12-13 11:00:00.000000',
                'fecha_salida' => '2026-12-13 21:00:00.000000',
                'motivo_salida' => 'Traslado',
            ],
            [
                'animal_id' => $this->vaca2,
                'lote_id' => $this->loteA,
                'fecha_ingreso' => '2026-12-13 10:00:00.000000',
                'fecha_salida' => null,
                'motivo_salida' => null,
            ],
            [
                'animal_id' => $this->vaca1,
                'lote_id' => $this->loteB,
                'fecha_ingreso' => '2026-12-13 21:00:00.000000',
                'fecha_salida' => null,
                'motivo_salida' => null,
            ],
            [
                'animal_id' => $this->macho,
                'lote_id' => $this->loteA,
                'fecha_ingreso' => '2026-12-13 10:00:00.000000',
                'fecha_salida' => null,
                'motivo_salida' => null,
            ],
        ]);
    }

    public function test_lote_de_ganado_agrupa_vacas_de_distintos_potreros_y_no_mueve_sus_ubicaciones(): void
    {
        $this->ingresar('administrador');
        $entrada = ['nombre' => 'Ordeño del día', 'estado' => true, 'animales' => [$this->vaca1, $this->vaca2, $this->macho]];
        $grupo = $this->postJson('/api/v1/lotes-ganado', $entrada)->assertCreated()
            ->assertJsonCount(3, 'data.animales')->json('data.id');
        $this->getJson("/api/v1/lotes-ganado/$grupo/vacas?fecha=2026-12-13")->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $this->vaca1)->assertJsonPath('data.1.id', $this->vaca2);
        $base = ['fecha' => '2026-12-13', 'turno' => 'PM', 'lote_ganado_id' => $grupo];
        $this->postJson(self::API, $base + ['lote_id' => $this->loteA])->assertUnprocessable();
        $this->postJson(self::API, $base + ['detalles' => [['animal_id' => $this->macho, 'litros_producidos' => '1']]])->assertUnprocessable();
        $ordeño = $this->postJson(self::API, $base + ['detalles' => [
            ['animal_id' => $this->vaca1, 'litros_producidos' => '4'],
            ['animal_id' => $this->vaca2, 'litros_producidos' => '5'],
        ]])->assertCreated()->assertJsonPath('data.lote_ganado.nombre', 'Ordeño del día')->json('data.id');
        $confirmar = ['clave_confirmacion' => (string) Str::uuid()];
        $this->postJson(self::API."/$ordeño/confirmar", $confirmar)->assertOk()->assertJsonPath('data.produccion', '9.000000');
        $this->putJson("/api/v1/lotes-ganado/$grupo", ['animales' => [$this->vaca1]] + $entrada)->assertOk();
        $this->getJson(self::API."/$ordeño")->assertJsonCount(2, 'data.detalles');
        $this->assertDatabaseHas('historial_lotes', ['animal_id' => $this->vaca1, 'lote_id' => $this->loteB, 'fecha_salida' => null]);
        $this->assertDatabaseHas('historial_lotes', ['animal_id' => $this->vaca2, 'lote_id' => $this->loteA, 'fecha_salida' => null]);
    }

    public function test_blade_presenta_lotes_de_ganado_y_carga_vacas_elegibles(): void
    {
        $this->ingresar('administrador', false);
        $this->get('/lotes-ganado/nuevo')->assertOk();
        $this->post('/lotes-ganado', ['nombre' => 'Ordeño', 'estado' => '1', 'animales' => [$this->vaca2]])
            ->assertSessionHasNoErrors();
        $grupo = DB::table('lotes_ganado')->where('nombre', 'Ordeño')->value('id');
        $this->get('/lotes-ganado')->assertOk()->assertSee('Editar lote Ordeño');
        $this->get("/lotes-ganado/$grupo")->assertOk()->assertSee('Editar lote Ordeño')->assertSee('LCH-02');
        $this->put("/lotes-ganado/$grupo", ['nombre' => 'Ordeño actualizado', 'estado' => '1', 'animales' => [$this->vaca1]])
            ->assertRedirect("/lotes-ganado/$grupo")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lotes_ganado', ['id' => $grupo, 'nombre' => 'Ordeño actualizado']);
        $this->assertDatabaseMissing('lote_ganado_animal', ['lote_ganado_id' => $grupo, 'animal_id' => $this->vaca2]);
        $this->get('/produccion-leche/nueva')->assertOk()->assertSee('Lote de ganado')->assertSee('Ordeño');
        $this->getJson("/produccion-leche/vacas-del-lote/$grupo?fecha=2026-12-13")
            ->assertOk()->assertExactJson(['data' => [$this->vaca1]]);
    }

    private function ingresar(string $rol = 'operador', bool $api = true): User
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

    public function test_permisos_de_produccion_lechera_en_blade_y_api(): void
    {
        $this->get('/produccion-leche')->assertRedirect('/');
        $this->getJson(self::API)->assertUnauthorized();

        $this->ingresar('facturador', false);
        $this->get('/produccion-leche')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');

        $this->ingresar('facturador', true);
        $this->getJson(self::API)->assertForbidden();
        $this->postJson(self::API, [])->assertForbidden();
    }

    public function test_flujo_blade_de_borrador_edicion_y_confirmacion(): void
    {
        $this->ingresar('operador', false);

        $this->get('/inicio')->assertOk()->assertSee('Producción lechera');
        $this->get('/produccion-leche/nueva')->assertOk()->assertSee('05:00:00')->assertSee('15:00:00');

        $this->post('/produccion-leche', [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [
                ['animal_id' => $this->vaca1, 'litros_producidos' => '12.500000'],
            ],
        ])->assertRedirect();

        $id = DB::table('entregas_leche')->value('id');
        $this->get("/produccion-leche/$id")->assertOk()->assertSee('12.50 L');

        $this->put("/produccion-leche/$id", [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [
                ['animal_id' => $this->vaca1, 'litros_producidos' => '12.500000'],
                ['animal_id' => $this->vaca2, 'litros_producidos' => '8.250000'],
            ],
        ])->assertRedirect("/produccion-leche/$id");

        $this->post("/produccion-leche/$id/confirmar", [
            'clave_confirmacion' => (string) Str::uuid(),
        ])->assertRedirect("/produccion-leche/$id");

        $this->get("/produccion-leche/$id")->assertOk()->assertSee('Confirmada')->assertSee('20.75 L');
        $this->get('/produccion-leche?turno=AM&estado=CONFIRMADA')->assertOk()->assertSee("Entrega #$id");
    }

    public function test_reglas_de_intervalo_elegibilidad_y_unicidad_en_api(): void
    {
        $this->ingresar('operador', true);

        // Vaca1 tiene salida exactamente a las 15:00:00 local (21:00:00 UTC) en loteA -> excluida en PM de loteA, incluida en PM de loteB
        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'PM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '10']],
        ])->assertStatus(422)->assertJsonValidationErrors(['detalles.0.animal_id']);

        // Macho rechazado
        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->macho, 'litros_producidos' => '10']],
        ])->assertStatus(422)->assertJsonValidationErrors(['detalles.0.animal_id']);

        // Nacimiento posterior a la fecha de ordeño rechazado
        $ternera = DB::table('animales')->insertGetId([
            'arete' => 'LCH-N1',
            'sexo' => 'H',
            'raza_id' => $this->raza,
            'categoria_animal_id' => $this->categoria,
            'proposito_productivo_id' => $this->proposito,
            'fecha_nacimiento' => '2026-12-14',
        ]);
        DB::table('historial_lotes')->insert([
            'animal_id' => $ternera,
            'lote_id' => $this->loteA,
            'fecha_ingreso' => '2026-12-13 10:00:00.000000',
        ]);
        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $ternera, 'litros_producidos' => '5']],
        ])->assertStatus(422)->assertJsonValidationErrors(['detalles.0.animal_id']);

        // Precisión y vaca duplicada en la misma entrega
        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [
                ['animal_id' => $this->vaca1, 'litros_producidos' => '5.1234567'],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['detalles.0.litros_producidos']);

        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [
                ['animal_id' => $this->vaca1, 'litros_producidos' => '5'],
                ['animal_id' => $this->vaca1, 'litros_producidos' => '4'],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['detalles.1.animal_id']);

        // Entrega vigente duplicada (lote, fecha, turno) -> 409
        $creada = $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '11.123456']],
        ])->assertCreated();

        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca2, 'litros_producidos' => '9']],
        ])->assertStatus(409);

        // Si existe una anulada para el mismo lote/fecha/turno, no bloquea una nueva vigente
        $actor = User::where('username', '!=', '')->first();
        DB::table('entregas_leche')->insert([
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteB,
            'turno' => 'PM',
            'estado' => 'ANULADA',
            'clave_confirmacion' => (string) Str::uuid(),
            'anulado_at' => '2026-12-13 22:00:00.000000',
            'anulado_by' => $actor->id,
            'motivo_anulacion' => 'Prueba',
        ]);
        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteB,
            'turno' => 'PM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '7.5']],
        ])->assertCreated();

        $this->assertSame('11.123456', $creada->json('data.produccion'));
    }

    public function test_v08_rechaza_vacia_vaca_duplicada_en_turno_doble_confirmacion_y_calcula_disponibilidad(): void
    {
        $actor = $this->ingresar('administrador', true);

        // 1. V08: Confirmar ordeño vacío -> 409
        $vacia = $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [],
        ])->assertCreated()->json('data.id');

        $this->postJson(self::API."/$vacia/confirmar", [
            'clave_confirmacion' => (string) Str::uuid(),
        ])->assertStatus(409);

        // Agregar detalle y confirmar
        $this->putJson(self::API."/$vacia", [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '15.000000']],
        ])->assertOk();

        $clave = (string) Str::uuid();
        $this->postJson(self::API."/$vacia/confirmar", ['clave_confirmacion' => $clave])
            ->assertOk()
            ->assertJsonPath('data.estado', 'CONFIRMADA')
            ->assertJsonPath('data.produccion', '15.000000')
            ->assertJsonPath('data.litros_disponibles', '15.000000');

        // Doble confirmación o edición de confirmada -> 409
        $this->postJson(self::API."/$vacia/confirmar", ['clave_confirmacion' => $clave])->assertStatus(409);
        $this->putJson(self::API."/$vacia", [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca2, 'litros_producidos' => '5']],
        ])->assertStatus(409);

        // 2. V08: Misma vaca en otra entrega del mismo día y turno (otro lote)
        // Traslado previo registrado en historial_lotes para que vaca1 pertenezca también a loteB en 2026-12-13 11:00 UTC (solo para probar el rechazo por entrega confirmada en otro lote)
        DB::table('historial_lotes')->insert([
            'animal_id' => $this->vaca1,
            'lote_id' => $this->loteB,
            'fecha_ingreso' => '2026-12-13 10:30:00.000000',
            'fecha_salida' => '2026-12-13 12:00:00.000000',
            'motivo_salida' => 'Caso prueba',
        ]);
        $otra = $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteB,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '5']],
        ])->assertCreated()->json('data.id');

        $this->postJson(self::API."/$otra/confirmar", [
            'clave_confirmacion' => (string) Str::uuid(),
        ])->assertStatus(409);

        // 3. Disponibilidad derivada desde detalles_facturas (aplicado = 1 vs 0)
        $lId = DB::table('unidades_medida')->where('codigo', 'L')->sole()->id;
        $cliente = DB::table('clientes')->insertGetId(['nombre' => 'Comprador']);
        $serie = DB::table('series_facturacion')->insertGetId(['prefijo' => 'FAC']);
        $producto = DB::table('productos')->insertGetId([
            'codigo' => 'LCH', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $lId, 'precio' => '20.0000',
        ]);
        $factura = DB::table('facturas')->insertGetId([
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente, 'created_by' => $actor->id,
        ]);
        DB::table('detalles_facturas')->insert([
            [
                'factura_id' => $factura, 'producto_id' => $producto, 'tipo' => 'LECHE', 'unidad_medida_id' => $lId,
                'entrega_leche_id' => $vacia, 'descripcion' => 'Leche', 'cantidad' => '4.250000',
                'precio_unitario' => '20.0000', 'subtotal' => '85.00', 'total' => '85.00', 'aplicado' => 1,
            ],
            [
                'factura_id' => $factura, 'producto_id' => $producto, 'tipo' => 'LECHE', 'unidad_medida_id' => $lId,
                'entrega_leche_id' => $vacia, 'descripcion' => 'Borrador', 'cantidad' => '3.000000',
                'precio_unitario' => '20.0000', 'subtotal' => '60.00', 'total' => '60.00', 'aplicado' => 0,
            ],
        ]);

        $this->getJson(self::API."/$vacia")
            ->assertOk()
            ->assertJsonPath('data.produccion', '15.000000')
            ->assertJsonPath('data.litros_aplicados', '4.250000')
            ->assertJsonPath('data.litros_disponibles', '10.750000');
    }

    public function test_fallo_de_auditoria_revierte_confirmacion(): void
    {
        $this->ingresar('operador', true);
        $id = $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca2, 'litros_producidos' => '9.5']],
        ])->assertCreated()->json('data.id');

        $this->instance(Auditoria::class, new class extends Auditoria
        {
            public function registrar(string $modulo, string $accion, ?User $actor, ?string $tabla, ?int $registro, ?array $antes, ?array $despues): void
            {
                if ($modulo === 'LECHE' && $accion === 'CONFIRMAR') {
                    throw new RuntimeException('Fallo simulado de auditoría.');
                }
                parent::registrar($modulo, $accion, $actor, $tabla, $registro, $antes, $despues);
            }
        });

        $this->postJson(self::API."/$id/confirmar", [
            'clave_confirmacion' => (string) Str::uuid(),
        ])->assertStatus(500);

        $fila = DB::table('entregas_leche')->where('id', $id)->sole();
        $this->assertSame('BORRADOR', $fila->estado);
        $this->assertNull($fila->clave_confirmacion);
    }

    public function test_anulacion_y_v08_entrega_facturada_en_blade_y_api(): void
    {
        $operador = $this->ingresar('operador', true);
        $borrador = $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '14.000000']],
        ])->assertCreated()->json('data.id');

        // Operador no puede anular
        $this->postJson(self::API."/$borrador/anular", ['motivo' => 'Intento'])->assertForbidden();

        // Confirmar borrador como operador
        $this->postJson(self::API."/$borrador/confirmar", ['clave_confirmacion' => (string) Str::uuid()])->assertOk();

        // Borrador separado para probar rechazo de anulación sobre borrador
        $borrador2 = $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteB,
            'turno' => 'PM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '6.000000']],
        ])->assertCreated()->json('data.id');

        $admin = $this->ingresar('administrador', true);
        $this->postJson(self::API."/$borrador2/anular", ['motivo' => 'Borrador'])->assertStatus(409);
        $this->postJson(self::API."/$borrador/anular", [])->assertStatus(422);

        // V08: entrega con línea aplicada (facturada) -> 409
        $lId = DB::table('unidades_medida')->where('codigo', 'L')->sole()->id;
        $cliente = DB::table('clientes')->insertGetId(['nombre' => 'Comprador']);
        $serie = DB::table('series_facturacion')->insertGetId(['prefijo' => 'FAC']);
        $producto = DB::table('productos')->insertGetId([
            'codigo' => 'LCH-A', 'nombre' => 'Leche', 'tipo' => 'LECHE', 'unidad_medida_id' => $lId, 'precio' => '20.0000',
        ]);
        $factura = DB::table('facturas')->insertGetId([
            'serie_facturacion_id' => $serie, 'cliente_id' => $cliente, 'created_by' => $admin->id,
        ]);
        $detalleFactura = DB::table('detalles_facturas')->insertGetId([
            'factura_id' => $factura, 'producto_id' => $producto, 'tipo' => 'LECHE', 'unidad_medida_id' => $lId,
            'entrega_leche_id' => $borrador, 'descripcion' => 'Leche', 'cantidad' => '5.000000',
            'precio_unitario' => '20.0000', 'subtotal' => '100.00', 'total' => '100.00', 'aplicado' => 1,
        ]);

        $this->postJson(self::API."/$borrador/anular", ['motivo' => 'Ya facturada'])->assertStatus(409);

        // Al pasar la línea de factura a aplicado = 0 (no aplicada), ya se puede anular
        DB::table('detalles_facturas')->where('id', $detalleFactura)->update(['aplicado' => 0]);
        $this->postJson(self::API."/$borrador/anular", ['motivo' => 'Error de captura'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'ANULADA')
            ->assertJsonPath('data.anulado_by', $admin->id)
            ->assertJsonPath('data.motivo_anulacion', 'Error de captura')
            ->assertJsonCount(1, 'data.detalles');

        // Doble anulación -> 409
        $this->postJson(self::API."/$borrador/anular", ['motivo' => 'Repetida'])->assertStatus(409);

        // Se libera (lote_id, fecha, turno, vigente) para registrar otra entrega
        $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '13.000000']],
        ])->assertCreated();
    }

    public function test_anulacion_en_blade(): void
    {
        $this->ingresar('operador', false);
        $this->post('/produccion-leche', [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca1, 'litros_producidos' => '10.000000']],
        ])->assertRedirect();

        $id = DB::table('entregas_leche')->value('id');
        $this->post("/produccion-leche/$id/confirmar", [
            'clave_confirmacion' => (string) Str::uuid(),
        ])->assertRedirect("/produccion-leche/$id");

        // Operador no puede anular
        $this->post("/produccion-leche/$id/anular", ['motivo' => 'Sin permiso'])->assertForbidden();
        $this->post('/logout')->assertRedirect('/');

        $this->ingresar('administrador', false);
        $this->post("/produccion-leche/$id/anular", ['motivo' => 'Anulada en web'])
            ->assertRedirect("/produccion-leche/$id");
        $this->get("/produccion-leche/$id")->assertOk()->assertSee('Anulada')->assertSee('Anulada en web');
    }

    public function test_fallo_de_auditoria_revierte_anulacion(): void
    {
        $this->ingresar('administrador', true);
        $id = $this->postJson(self::API, [
            'fecha' => '2026-12-13',
            'lote_id' => $this->loteA,
            'turno' => 'AM',
            'detalles' => [['animal_id' => $this->vaca2, 'litros_producidos' => '9.5']],
        ])->assertCreated()->json('data.id');

        $this->postJson(self::API."/$id/confirmar", ['clave_confirmacion' => (string) Str::uuid()])->assertOk();

        $this->instance(Auditoria::class, new class extends Auditoria
        {
            public function registrar(string $modulo, string $accion, ?User $actor, ?string $tabla, ?int $registro, ?array $antes, ?array $despues): void
            {
                if ($modulo === 'LECHE' && $accion === 'ANULAR') {
                    throw new RuntimeException('Fallo simulado de auditoría.');
                }
                parent::registrar($modulo, $accion, $actor, $tabla, $registro, $antes, $despues);
            }
        });

        $this->postJson(self::API."/$id/anular", ['motivo' => 'Rollback'])->assertStatus(500);

        $fila = DB::table('entregas_leche')->where('id', $id)->sole();
        $this->assertSame('CONFIRMADA', $fila->estado);
        $this->assertNull($fila->anulado_at);
        $this->assertNull($fila->anulado_by);
        $this->assertNull($fila->motivo_anulacion);
    }
}
