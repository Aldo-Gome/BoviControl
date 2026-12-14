<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class BitacorasTest extends TestCase
{
    private const API = '/api/v1/bitacoras';

    private int $animal;

    private int $otro;

    private int $lote;

    private int $insumo;

    private int $kg;

    private int $g;

    private int $evento;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        $datos = [
            'raza_id' => DB::table('razas')->insertGetId(['nombre' => 'Prueba']),
            'categoria_animal_id' => DB::table('categorias_animales')->insertGetId(['nombre' => 'General']),
            'proposito_productivo_id' => DB::table('propositos_productivos')->insertGetId(['nombre' => 'Prueba']),
            'sexo' => 'H',
        ];
        $this->animal = DB::table('animales')->insertGetId(['arete' => 'BIT-01'] + $datos);
        $this->otro = DB::table('animales')->insertGetId(['arete' => 'BIT-02'] + $datos);
        $this->lote = DB::table('lotes')->insertGetId(['nombre' => 'Prueba', 'capacidad' => 2, 'tipo' => 'POTRERO']);
        $this->kg = DB::table('unidades_medida')->where('codigo', 'KG')->sole()->id;
        $this->g = DB::table('unidades_medida')->where('codigo', 'G')->sole()->id;
        $categoria = DB::table('categorias_insumos')->insertGetId(['nombre' => 'Prueba']);
        $this->insumo = DB::table('insumos')->insertGetId([
            'codigo' => 'BIT-INS', 'nombre' => 'Prueba', 'unidad_medida_id' => $this->kg,
            'categoria_insumo_id' => $categoria, 'costo_unitario' => '15.1234',
        ]);
        $this->evento = DB::table('tipos_eventos_sanitarios')->insertGetId(['nombre' => 'Observación']);
        foreach ([$this->animal, $this->otro] as $animal) {
            DB::table('historial_lotes')->insert([
                'animal_id' => $animal, 'lote_id' => $this->lote, 'fecha_ingreso' => '2026-12-13 10:00:00',
                'fecha_salida' => '2026-12-13 15:00:00', 'motivo_salida' => 'Traslado',
            ]);
        }
    }

    private function ingresar(string $rol = 'operador', bool $api = true): void
    {
        $clave = Str::random(24);
        $actor = User::factory()->create(['rol_id' => Rol::where('codigo', $rol)->sole()->id, 'password' => $clave]);
        $credenciales = ['username' => $actor->username, 'password' => $clave];
        if ($api) {
            $this->withToken($this->postJson('/api/v1/login', $credenciales)->assertOk()->json('data.token'));
        } else {
            $this->post('/login', $credenciales)->assertRedirect('/inicio');
        }
    }

    private function stock(): void
    {
        $actor = User::sole();
        DB::table('insumos')->where('id', $this->insumo)->update(['stock_actual' => '2.000000']);
        DB::table('movimientos_inventario')->insert([
            'insumo_id' => $this->insumo, 'sentido' => 'ENTRADA', 'cantidad' => '2.000000', 'origen' => 'APERTURA',
            'fecha' => '2026-12-13 10:00:00', 'costo_unitario' => '15.1234', 'clave_operacion' => (string) Str::uuid(),
            'created_by' => $actor->id,
        ]);
    }

    private function fila(int $animal, string $cantidad = '500'): array
    {
        return ['animal_id' => $animal, 'insumo_id' => $this->insumo, 'cantidad' => $cantidad, 'unidad_medida_id' => $this->g];
    }

    private function alimentacion(array $detalles): array
    {
        return ['lote_id' => $this->lote, 'fecha' => '2026-12-13T06:00', 'detalles' => $detalles, 'observacion' => 'Suministro'];
    }

    private function clave(): array
    {
        return ['clave_confirmacion' => (string) Str::uuid()];
    }

    public function test_v06_alimentacion_historica_confirmacion_unica_y_contrapartidas_exactas(): void
    {
        $this->ingresar('administrador');
        $this->stock();
        $datos = $this->alimentacion([$this->fila($this->animal), $this->fila($this->otro)]);
        $creado = $this->postJson(self::API.'/alimentacion', ['fecha' => '2026-12-13T09:00'] + $datos)
            ->assertCreated()->assertJsonPath('data.estado', 'BORRADOR')->assertJsonPath('data.detalles.0.cantidad', '0.500000');
        $url = $creado->headers->get('Location');
        $this->getJson($url)->assertOk()->assertJsonPath('data.detalles.1.arete', 'BIT-02');
        $this->postJson("$url/confirmar", $this->clave())->assertConflict()->assertJsonValidationErrors('detalles');
        $this->putJson($url, $datos)->assertOk()->assertJsonPath('data.fecha', '2026-12-13T12:00:00.000000Z');
        $this->assertDatabaseMissing('movimientos_inventario', ['origen' => 'ALIMENTACION']);
        $clave = $this->clave();
        $this->postJson("$url/confirmar", $clave)->assertOk()->assertJsonPath('data.estado', 'CONFIRMADA');
        $this->postJson("$url/confirmar", $clave)->assertConflict();
        $this->putJson($url, $datos)->assertConflict();
        $this->getJson(self::API.'/alimentacion?estado=CONFIRMADA&buscar=sum')->assertJsonPath('meta.total', 1);
        $salidas = DB::table('movimientos_inventario')->where('origen', 'ALIMENTACION')->get();
        $this->assertCount(2, $salidas);
        $this->assertCount(2, $salidas->pluck('detalle_alimentacion_id')->unique());
        $this->assertSame('1.000000', DB::table('insumos')->where('id', $this->insumo)->value('stock_actual'));
        $this->assertDatabaseHas('auditorias', ['modulo' => 'ALIMENTACION', 'accion' => 'CONFIRMAR', 'origen' => 'API']);

        $originales = $this->getJson($url)->json('data.detalles');
        DB::table('insumos')->where('id', $this->insumo)->update(['costo_unitario' => '18.0000']);
        $this->postJson("$url/anular", ['motivo' => '  '])->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->postJson("$url/anular", ['motivo' => 'Suministro registrado dos veces'])
            ->assertOk()->assertJsonPath('data.estado', 'ANULADA')
            ->assertJsonPath('data.motivo_anulacion', 'Suministro registrado dos veces')
            ->assertJsonPath('data.anulado_by', User::sole()->id)
            ->assertJsonPath('data.detalles', $originales)->assertJsonStructure(['data' => ['anulado_at']]);
        $this->postJson("$url/anular", ['motivo' => 'Reintento'])->assertConflict();
        $this->postJson("$url/confirmar", $this->clave())->assertConflict();
        $this->putJson($url, $datos)->assertConflict();
        foreach ($salidas as $salida) {
            $this->assertDatabaseHas('movimientos_inventario', (array) $salida);
            $reverso = DB::table('movimientos_inventario')->where('reversa_de_id', $salida->id)->sole();
            $this->assertSame('ENTRADA', $reverso->sentido);
            $this->assertSame('REVERSO', $reverso->origen);
            $this->assertSame($salida->insumo_id, $reverso->insumo_id);
            $this->assertSame($salida->cantidad, $reverso->cantidad);
            $this->assertSame($salida->costo_unitario, $reverso->costo_unitario);
            $this->assertNull($reverso->detalle_alimentacion_id);
        }
        $this->assertSame(2, DB::table('movimientos_inventario')->where('origen', 'REVERSO')->count());
        $saldo = DB::table('movimientos_inventario')->where('insumo_id', $this->insumo)
            ->selectRaw("SUM(IF(sentido = 'ENTRADA', cantidad, -cantidad)) AS saldo")->value('saldo');
        $this->assertSame('2.000000', $saldo);
        $this->assertSame($saldo, DB::table('insumos')->where('id', $this->insumo)->value('stock_actual'));
        $this->assertDatabaseHas('auditorias', ['modulo' => 'ALIMENTACION', 'accion' => 'ANULAR', 'origen' => 'API']);
    }

    public function test_stock_agregado_y_fallo_del_segundo_asiento_revierte_toda_la_confirmacion(): void
    {
        $this->ingresar();
        $this->stock();
        $auditoria = $this->partialMock(Auditoria::class);
        $auditoria->shouldReceive('registrar')->byDefault()->passthru();
        $consumo = fn ($modulo, $accion) => $modulo === 'BODEGA' && $accion === 'ALIMENTACION';
        $auditoria->shouldReceive('registrar')->withArgs($consumo)->once()->ordered()->passthru();
        $auditoria->shouldReceive('registrar')->withArgs($consumo)->once()->ordered()->andThrow(new RuntimeException('Fallo del segundo asiento'));
        $creado = $this->postJson(self::API.'/alimentacion', $this->alimentacion([
            $this->fila($this->animal, '1500'), $this->fila($this->otro, '1000'),
        ]))->assertCreated();
        $url = $creado->headers->get('Location');
        $this->postJson("$url/confirmar", $this->clave())->assertConflict()->assertJsonValidationErrors('detalles');
        $this->putJson($url, $this->alimentacion([$this->fila($this->animal), $this->fila($this->otro)]))->assertOk();
        $this->postJson("$url/confirmar", $this->clave())->assertServerError();
        $this->assertDatabaseHas('bitacoras_alimentacion', ['id' => $creado->json('data.id'), 'estado' => 'BORRADOR', 'clave_confirmacion' => null]);
        $this->assertDatabaseMissing('movimientos_inventario', ['origen' => 'ALIMENTACION']);
        $this->assertDatabaseHas('insumos', ['id' => $this->insumo, 'stock_actual' => '2.000000']);
        $this->assertDatabaseMissing('auditorias', ['modulo' => 'BODEGA', 'accion' => 'ALIMENTACION']);
    }

    public function test_sanidad_con_y_sin_consumo_rechaza_dosis_cero_y_seguimiento_anterior(): void
    {
        $this->ingresar();
        $this->stock();
        $base = ['fecha' => '2026-12-13T23:30', 'tipo_evento_sanitario_id' => $this->evento];
        $ruta = self::API.'/sanidad';
        $this->postJson($ruta, $base + ['detalles' => [$this->fila($this->animal, '0')]])
            ->assertUnprocessable()->assertJsonValidationErrors('detalles.0.cantidad');
        $this->postJson($ruta, $base + ['detalles' => [['animal_id' => $this->animal, 'proxima_aplicacion' => '2026-12-12']]])
            ->assertUnprocessable()->assertJsonValidationErrors('detalles.0.proxima_aplicacion');
        $this->postJson($ruta, $base + ['detalles' => [['animal_id' => $this->animal, 'cantidad' => '1']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['detalles.0.insumo_id', 'detalles.0.unidad_medida_id']);
        $creado = $this->postJson($ruta, $base + ['detalles' => [
            $this->fila($this->animal) + ['proxima_aplicacion' => '2026-12-13'], ['animal_id' => $this->otro],
        ]])->assertCreated()->assertJsonPath('data.detalles.1.cantidad', null);
        $this->postJson($creado->headers->get('Location').'/confirmar', $this->clave())
            ->assertOk()->assertJsonPath('data.estado', 'CONFIRMADA');
        $detalleSinConsumo = DB::table('detalles_sanidad')->whereNull('insumo_id')->sole();
        $this->assertNull($detalleSinConsumo->dosis);
        $this->assertDatabaseMissing('movimientos_inventario', ['detalle_sanidad_id' => $detalleSinConsumo->id]);
        $this->assertSame('0.500000', DB::table('movimientos_inventario')->where('origen', 'SANIDAD')->sole()->cantidad);
        $this->assertSame('1.500000', DB::table('insumos')->where('id', $this->insumo)->value('stock_actual'));
    }

    public function test_blade_crea_edita_y_confirma_un_borrador_sanitario(): void
    {
        $this->ingresar(api: false);
        $this->get('/inicio')->assertSee('Alimentación')->assertSee('Sanidad');
        $this->get('/eventos-sanitarios')->assertOk()->assertSee('Observación');
        $this->post('/eventos-sanitarios', ['nombre' => 'Prueba'])->assertForbidden();
        $this->get('/bitacoras/sanidad/nueva')->assertOk()->assertSee('Nueva bitácora');
        $datos = ['fecha' => '2026-12-13T10:00:00', 'tipo_evento_sanitario_id' => $this->evento];
        $this->post('/bitacoras/sanidad', $datos)->assertSessionHasNoErrors();
        $id = DB::table('bitacoras_sanidad')->sole()->id;
        $url = "/bitacoras/sanidad/$id";
        $this->post("$url/confirmar", $this->clave())->assertSessionHasErrors('detalles');
        $this->get("$url/editar")->assertOk();
        $this->put($url, $datos + ['detalles' => [['animal_id' => $this->animal, 'observacion' => 'Seguimiento']]])->assertRedirect($url);
        $this->get($url)->assertSee('Sin consumo de insumo')->assertSee('Seguimiento')->assertSee('Confirmar bitácora');
        $this->post("$url/confirmar", $this->clave())->assertRedirect($url);
        $this->get($url)->assertSee('Confirmada')->assertDontSee('Editar borrador');
        $this->assertDatabaseHas('auditorias', ['modulo' => 'SANIDAD', 'accion' => 'CONFIRMAR', 'origen' => 'WEB']);
    }

    public function test_catalogo_permisos_y_unidad_fija_desde_el_borrador(): void
    {
        $this->getJson(self::API.'/sanidad')->assertUnauthorized();
        $this->ingresar('administrador');
        $url = '/api/v1/eventos-sanitarios';
        $evento = $this->postJson($url, ['nombre' => 'Control'])->assertCreated()->json('data.id');
        $this->getJson("$url/$evento")->assertOk()->assertJsonPath('data.estado', true);
        $this->patchJson("$url/$evento", ['estado' => false])->assertOk()->assertJsonPath('data.estado', false);
        $this->getJson($url)->assertOk()->assertJsonPath('meta.total', 2);
        $this->postJson(self::API.'/alimentacion', $this->alimentacion([$this->fila($this->animal)]))->assertCreated();
        $this->patchJson("/api/v1/bodega/insumos/$this->insumo", ['unidad_medida_id' => $this->g])
            ->assertConflict()->assertJsonValidationErrors('unidad_medida_id');
    }

    public function test_fallo_del_segundo_reverso_conserva_confirmacion_y_saldo(): void
    {
        $this->ingresar('administrador');
        $this->stock();
        $auditoria = $this->partialMock(Auditoria::class);
        $auditoria->shouldReceive('registrar')->byDefault()->passthru();
        $reverso = fn ($modulo, $accion) => $modulo === 'BODEGA' && $accion === 'REVERSO';
        $auditoria->shouldReceive('registrar')->withArgs($reverso)->once()->ordered()->passthru();
        $auditoria->shouldReceive('registrar')->withArgs($reverso)->once()->ordered()->andThrow(new RuntimeException('Fallo del segundo reverso'));
        $creado = $this->postJson(self::API.'/alimentacion', $this->alimentacion([
            $this->fila($this->animal), $this->fila($this->otro),
        ]))->assertCreated();
        $url = $creado->headers->get('Location');
        $this->postJson("$url/confirmar", $this->clave())->assertOk();
        $this->postJson("$url/anular", ['motivo' => 'Corrección'])->assertServerError();
        $this->assertDatabaseHas('bitacoras_alimentacion', [
            'id' => $creado->json('data.id'), 'estado' => 'CONFIRMADA', 'anulado_at' => null, 'motivo_anulacion' => null,
        ]);
        $this->assertDatabaseHas('insumos', ['id' => $this->insumo, 'stock_actual' => '1.000000']);
        $this->assertDatabaseMissing('movimientos_inventario', ['origen' => 'REVERSO']);
        $this->assertDatabaseMissing('auditorias', ['accion' => 'REVERSO']);
        $this->assertDatabaseMissing('auditorias', ['accion' => 'ANULAR']);
    }

    public function test_anulacion_sanitaria_restituye_insumo_dado_de_baja_y_omite_atenciones_sin_consumo(): void
    {
        $this->ingresar('administrador');
        $this->stock();
        $url = $this->postJson(self::API.'/sanidad', [
            'fecha' => '2026-12-13T06:00', 'tipo_evento_sanitario_id' => $this->evento,
            'detalles' => [$this->fila($this->animal, '2000'), ['animal_id' => $this->otro]],
        ])->assertCreated()->headers->get('Location');
        $this->postJson("$url/anular", ['motivo' => 'Es borrador'])->assertConflict();
        $this->postJson("$url/confirmar", $this->clave())->assertOk();
        $this->deleteJson("/api/v1/bodega/insumos/$this->insumo")->assertNoContent();
        $original = DB::table('movimientos_inventario')->where('origen', 'SANIDAD')->sole();
        $this->postJson("$url/anular", ['motivo' => 'Ajuste del registro sanitario'])->assertOk()
            ->assertJsonPath('data.estado', 'ANULADA')->assertJsonCount(2, 'data.detalles');
        $this->assertDatabaseHas('insumos', [
            'id' => $this->insumo, 'estado' => 1, 'stock_actual' => '2.000000', 'deleted_at' => null, 'deleted_by' => null,
        ]);
        $reverso = DB::table('movimientos_inventario')->where('origen', 'REVERSO')->sole();
        $this->assertSame($original->id, $reverso->reversa_de_id);
        $this->assertSame('2.000000', $reverso->cantidad);
        $this->assertNull($reverso->detalle_sanidad_id);
        $this->assertDatabaseHas('auditorias', ['modulo' => 'BODEGA', 'accion' => 'REACTIVAR_POR_RESTITUCION', 'registro_id' => $this->insumo]);
    }

    public function test_blade_anula_atencion_sin_consumo_y_conserva_el_motivo(): void
    {
        $this->ingresar('administrador', false);
        $this->post('/bitacoras/sanidad', [
            'fecha' => '2026-12-13T06:00', 'tipo_evento_sanitario_id' => $this->evento,
            'detalles' => [['animal_id' => $this->animal]],
        ])->assertSessionHasNoErrors();
        $url = '/bitacoras/sanidad/'.DB::table('bitacoras_sanidad')->sole()->id;
        $this->post("$url/confirmar", $this->clave())->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Anular bitácora confirmada');
        $this->post("$url/anular", ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->post("$url/anular", ['motivo' => 'Atención duplicada'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Atención duplicada')->assertSee('Sin consumo de insumo')
            ->assertDontSee('Anular bitácora confirmada');
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->assertDatabaseHas('auditorias', ['modulo' => 'SANIDAD', 'accion' => 'ANULAR', 'origen' => 'WEB']);
    }

    public function test_operador_puede_confirmar_pero_no_anular(): void
    {
        $this->ingresar();
        $url = $this->postJson(self::API.'/sanidad', [
            'fecha' => '2026-12-13T06:00', 'tipo_evento_sanitario_id' => $this->evento,
            'detalles' => [['animal_id' => $this->animal]],
        ])->assertCreated()->headers->get('Location');
        $this->postJson("$url/confirmar", $this->clave())->assertOk();
        $this->postJson("$url/anular", ['motivo' => 'Corrección'])->assertForbidden();
        $this->getJson($url)->assertJsonPath('data.estado', 'CONFIRMADA');
    }

    public function test_facturador_no_accede_a_bitacoras(): void
    {
        $this->ingresar('facturador');
        $this->getJson(self::API.'/alimentacion')->assertForbidden();
        $this->postJson(self::API.'/sanidad', [])->assertForbidden();
    }
}
