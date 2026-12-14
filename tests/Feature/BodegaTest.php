<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\UnidadMedida;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class BodegaTest extends TestCase
{
    private const API = '/api/v1/bodega';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
    }

    private function ingresar(string $rol = 'administrador', bool $api = true): void
    {
        $clave = Str::random(32);
        $actor = User::factory()->create(['rol_id' => Rol::where('codigo', $rol)->sole()->id, 'password' => $clave]);
        $datos = ['username' => $actor->username, 'password' => $clave];
        if ($api) {
            $this->withToken($this->postJson('/api/v1/login', $datos)->assertOk()->json('data.token'));
        } else {
            $this->post('/login', $datos)->assertRedirect('/inicio');
        }
    }

    private function unidad(string $codigo): int
    {
        return UnidadMedida::where('codigo', $codigo)->sole()->id;
    }

    private function ficha(int $categoria, string $unidad = 'KG'): array
    {
        return ['codigo' => 'INS-01', 'nombre' => 'Concentrado', 'categoria_insumo_id' => $categoria,
            'unidad_medida_id' => $this->unidad($unidad), 'stock_minimo' => '1', 'costo_unitario' => '15.1234'];
    }

    private function movimiento(string $cantidad, string $unidad = 'G', array $campos = []): array
    {
        return $campos + ['origen' => 'COMPRA', 'cantidad' => $cantidad,
            'unidad_medida_id' => $this->unidad($unidad), 'clave_operacion' => (string) Str::uuid()];
    }

    public function test_v05_conversion_apertura_compra_agotamiento_y_conciliacion(): void
    {
        $this->ingresar();
        $this->getJson(self::API.'/unidades')->assertOk()->assertJsonCount(5, 'data');
        $categoria = $this->postJson(self::API.'/categorias', ['nombre' => 'Alimentos'])->assertCreated();
        $this->getJson($categoria->headers->get('Location'))->assertOk()->assertJsonPath('data.nombre', 'Alimentos');
        $id = $categoria->json('data.id');
        $this->patchJson(self::API."/categorias/$id", ['nombre' => 'Alimentos de bodega'])->assertOk();
        $ficha = $this->ficha($id);
        $this->postJson(self::API.'/insumos', $ficha + ['stock_actual' => '10'])->assertUnprocessable();
        $creado = $this->postJson(self::API.'/insumos', $ficha)->assertCreated()->assertJsonPath('data.stock_actual', '0.000000');
        $insumo = $creado->json('data.id');
        $url = self::API."/insumos/$insumo";
        $libro = "$url/movimientos";
        $apertura = $this->movimiento('500', 'G', ['origen' => 'APERTURA']);
        $asiento = $this->postJson($libro, $apertura)->assertCreated()
            ->assertJsonPath('data.cantidad', '0.500000')->assertJsonPath('data.costo_unitario', '15.1234');
        $this->getJson($asiento->headers->get('Location'))->assertOk();
        $this->postJson($libro, $this->movimiento('1', 'KG', ['origen' => 'APERTURA']))->assertConflict();
        $this->postJson($libro, $this->movimiento('1', 'L'))->assertUnprocessable()->assertJsonValidationErrors('unidad_medida_id');
        $this->postJson($libro, $this->movimiento('0.000001'))->assertUnprocessable()->assertJsonValidationErrors('cantidad');
        $this->patchJson($url, ['unidad_medida_id' => $this->unidad('G')])->assertConflict();
        $this->deleteJson($url)->assertConflict();
        $this->getJson(self::API.'/insumos?buscar=concentrado&bajo_minimo=1')->assertOk()->assertJsonPath('meta.total', 1);
        $this->patchJson($url, ['costo_unitario' => '20.0000'])->assertOk();
        $compra = $this->movimiento('500');
        $this->postJson($libro, $compra)->assertCreated()->assertJsonPath('data.costo_unitario', '20.0000');
        $this->postJson($libro, $compra)->assertConflict()->assertJsonValidationErrors('clave_operacion');
        $ajuste = ['origen' => 'AJUSTE', 'sentido' => 'SALIDA'];
        $this->postJson($libro, $this->movimiento('1', 'KG', $ajuste))->assertUnprocessable()->assertJsonValidationErrors('observacion');
        $ajuste += ['observacion' => 'Conteo físico'];
        $this->postJson($libro, $this->movimiento('1.000001', 'KG', $ajuste))->assertConflict();
        $this->postJson($libro, $this->movimiento('1', 'KG', $ajuste))->assertCreated();
        $this->getJson($url)->assertJsonPath('data.stock_actual', '0.000000');
        $saldo = DB::table('movimientos_inventario')->where('insumo_id', $insumo)
            ->selectRaw("SUM(IF(sentido = 'ENTRADA', cantidad, -cantidad)) AS saldo")->value('saldo');
        $this->assertSame('0.000000', $saldo);
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonPath('data.baja', true);
        $this->getJson($libro)->assertOk()->assertJsonPath('meta.total', 3);
        $this->assertDatabaseHas('auditorias', ['tabla' => 'movimientos_inventario', 'origen' => 'API', 'accion' => 'AJUSTE']);
    }

    public function test_conteos_enteros_y_reversion_al_fallar_auditoria(): void
    {
        $this->ingresar();
        $categoria = DB::table('categorias_insumos')->insertGetId(['nombre' => 'Equipo']);
        $datos = $this->ficha($categoria, 'UND');
        $this->postJson(self::API.'/insumos', ['stock_minimo' => '1.5'] + $datos)->assertUnprocessable();
        $id = $this->postJson(self::API.'/insumos', $datos)->assertCreated()->json('data.id');
        $libro = self::API."/insumos/$id/movimientos";
        $this->postJson($libro, $this->movimiento('0.5', 'UND'))->assertUnprocessable();
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new RuntimeException('Fallo simulado'));
        $this->postJson($libro, $this->movimiento('1', 'UND'))->assertServerError();
        $this->assertDatabaseHas('insumos', ['id' => $id, 'stock_actual' => '0.000000']);
        $this->assertDatabaseMissing('movimientos_inventario', ['insumo_id' => $id]);
    }

    public function test_blade_registra_categoria_insumo_y_movimiento(): void
    {
        $this->ingresar(api: false);
        $this->get('/inicio')->assertSee('Bodega e insumos');
        $this->post('/bodega/categorias', ['nombre' => 'Alimentos'])->assertSessionHasNoErrors();
        $this->get('/bodega/catalogos')->assertOk()->assertSee('Alimentos');
        $this->get('/bodega/insumos/nuevo')->assertOk()->assertSee('Unidad de stock');
        $this->post('/bodega/insumos', $this->ficha(DB::table('categorias_insumos')->sole()->id))->assertSessionHasNoErrors();
        $id = DB::table('insumos')->sole()->id;
        $url = "/bodega/insumos/$id";
        $this->get($url)->assertOk()->assertSee('Registrar movimiento');
        $this->get("$url/editar")->assertOk()->assertSee('Concentrado');
        $this->post("$url/movimientos", $this->movimiento('500'))->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('0.500000 KG')->assertSee('COMPRA');
        $this->assertDatabaseHas('auditorias', ['tabla' => 'movimientos_inventario', 'accion' => 'COMPRA', 'origen' => 'WEB']);
    }

    public function test_api_revierte_apertura_compra_y_ajuste_con_sus_datos_originales(): void
    {
        $this->ingresar();
        $insumo = $this->crearInsumo();
        $url = self::API."/insumos/$insumo";
        $libro = "$url/movimientos";
        $apertura = $this->postJson($libro, $this->movimiento('500', 'G', ['origen' => 'APERTURA']))->assertCreated()->json('data');
        $compra = $this->postJson($libro, $this->movimiento('1', 'KG'))->assertCreated()->json('data');
        $ajuste = $this->postJson($libro, $this->movimiento('1.5', 'KG', [
            'origen' => 'AJUSTE', 'sentido' => 'SALIDA', 'observacion' => 'Conteo físico',
        ]))->assertCreated()->json('data');
        $this->patchJson($url, ['costo_unitario' => '22.0000'])->assertOk();
        $this->postJson("$libro/{$compra['id']}/reversos", $this->motivo())->assertConflict()->assertJsonValidationErrors('cantidad');
        $this->assertDatabaseMissing('movimientos_inventario', ['reversa_de_id' => $compra['id']]);

        foreach ([$ajuste, $compra, $apertura] as $original) {
            $ruta = "$libro/{$original['id']}/reversos";
            $this->postJson($ruta, ['clave_operacion' => (string) Str::uuid()])->assertUnprocessable()->assertJsonValidationErrors('motivo');
            $reverso = $this->postJson($ruta, $this->motivo() + ['cantidad' => '99', 'costo_unitario' => '99', 'sentido' => 'SALIDA'])
                ->assertCreated()->assertJsonPath('data.origen', 'REVERSO')
                ->assertJsonPath('data.reversa_de_id', $original['id'])
                ->assertJsonPath('data.insumo_id', $insumo)
                ->assertJsonPath('data.cantidad', $original['cantidad'])
                ->assertJsonPath('data.costo_unitario', $original['costo_unitario'])
                ->assertJsonPath('data.sentido', $original['sentido'] === 'ENTRADA' ? 'SALIDA' : 'ENTRADA')
                ->assertJsonPath('data.observacion', 'Corrección documentada');
            $this->getJson($reverso->headers->get('Location'))->assertOk();
            $this->postJson($ruta, $this->motivo())->assertConflict()->assertJsonValidationErrors('movimiento');
            $this->getJson("$libro/{$original['id']}")->assertExactJson(['data' => $original]);
            $this->postJson($libro.'/'.$reverso->json('data.id').'/reversos', $this->motivo())
                ->assertConflict()->assertJsonValidationErrors('movimiento');
        }

        $this->getJson($url)->assertJsonPath('data.stock_actual', '0.000000');
        $this->getJson($libro)->assertJsonPath('meta.total', 6);
        $saldo = DB::table('movimientos_inventario')->where('insumo_id', $insumo)
            ->selectRaw("SUM(IF(sentido = 'ENTRADA', cantidad, -cantidad)) AS saldo")->value('saldo');
        $this->assertSame('0.000000', $saldo);
        $this->assertSame(3, DB::table('auditorias')->where(['tabla' => 'movimientos_inventario', 'origen' => 'API', 'accion' => 'REVERSO'])->count());
    }

    public function test_reverso_valida_pertenencia_clave_e_insumo_activo(): void
    {
        $this->ingresar();
        $a = $this->crearInsumo();
        $b = $this->crearInsumo('INS-02');
        $libro = self::API."/insumos/$a/movimientos";
        $compra = $this->postJson($libro, $this->movimiento('1', 'KG'))->assertCreated()->json('data');
        $this->postJson(self::API."/insumos/$b/movimientos/{$compra['id']}/reversos", $this->motivo())->assertNotFound();
        $ruta = "$libro/{$compra['id']}/reversos";
        $this->postJson($ruta, ['motivo' => 'Prueba', 'clave_operacion' => 'inválida'])->assertUnprocessable();
        $this->postJson($ruta, ['clave_operacion' => $compra['clave_operacion']] + $this->motivo())
            ->assertConflict()->assertJsonValidationErrors('clave_operacion');
        $ajuste = $this->postJson($libro, $this->movimiento('1', 'KG', [
            'origen' => 'AJUSTE', 'sentido' => 'SALIDA', 'observacion' => 'Conteo',
        ]))->assertCreated()->json('data.id');
        $this->patchJson(self::API."/insumos/$a", ['estado' => false])->assertOk();
        $this->postJson("$libro/$ajuste/reversos", $this->motivo())->assertConflict()->assertJsonValidationErrors('insumo');
    }

    public function test_consumo_sanitario_no_admite_reverso_manual(): void
    {
        $this->ingresar();
        $insumo = $this->crearInsumo();
        $libro = self::API."/insumos/$insumo/movimientos";
        $this->postJson($libro, $this->movimiento('1', 'KG'))->assertCreated();
        $animal = DB::table('animales')->insertGetId([
            'arete' => 'SAN-01', 'sexo' => 'H',
            'raza_id' => DB::table('razas')->insertGetId(['nombre' => 'Prueba']),
            'categoria_animal_id' => DB::table('categorias_animales')->insertGetId(['nombre' => 'General']),
            'proposito_productivo_id' => DB::table('propositos_productivos')->insertGetId(['nombre' => 'Prueba']),
        ]);
        $bitacora = DB::table('bitacoras_sanidad')->insertGetId([
            'fecha' => now('UTC'), 'tipo_evento_sanitario_id' => DB::table('tipos_eventos_sanitarios')->insertGetId(['nombre' => 'Prueba']),
            'estado' => 'CONFIRMADA', 'clave_confirmacion' => (string) Str::uuid(),
        ]);
        $detalle = DB::table('detalles_sanidad')->insertGetId([
            'bitacora_sanidad_id' => $bitacora, 'animal_id' => $animal, 'insumo_id' => $insumo, 'dosis' => '0.500000',
        ]);
        $movimiento = DB::table('movimientos_inventario')->insertGetId([
            'insumo_id' => $insumo, 'sentido' => 'SALIDA', 'cantidad' => '0.500000', 'costo_unitario' => '15.1234',
            'fecha' => now('UTC'), 'origen' => 'SANIDAD', 'detalle_sanidad_id' => $detalle,
            'clave_operacion' => (string) Str::uuid(), 'created_by' => User::sole()->id,
        ]);
        DB::table('insumos')->where('id', $insumo)->update(['stock_actual' => '0.500000']);
        $this->postJson("$libro/$movimiento/reversos", $this->motivo())->assertConflict()->assertJsonValidationErrors('movimiento');
        $this->assertDatabaseMissing('movimientos_inventario', ['reversa_de_id' => $movimiento]);
        $this->assertDatabaseHas('insumos', ['id' => $insumo, 'stock_actual' => '0.500000']);
    }

    public function test_fallo_de_auditoria_revierte_la_contrapartida_y_el_saldo(): void
    {
        $this->ingresar();
        $insumo = $this->crearInsumo();
        $libro = self::API."/insumos/$insumo/movimientos";
        $movimiento = $this->postJson($libro, $this->movimiento('1', 'KG'))->assertCreated()->json('data.id');
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new RuntimeException('Fallo simulado'));
        $this->postJson("$libro/$movimiento/reversos", $this->motivo())->assertServerError();
        $this->assertDatabaseMissing('movimientos_inventario', ['reversa_de_id' => $movimiento]);
        $this->assertDatabaseHas('insumos', ['id' => $insumo, 'stock_actual' => '1.000000']);
    }

    public function test_blade_revierte_y_muestra_el_vinculo_en_el_libro(): void
    {
        $this->ingresar(api: false);
        $insumo = $this->crearInsumo();
        $url = "/bodega/insumos/$insumo";
        $this->post("$url/movimientos", $this->movimiento('500'))->assertRedirect($url);
        $original = DB::table('movimientos_inventario')->sole()->id;
        $this->get($url)->assertOk()->assertSee("Revertir asiento #$original");
        $this->post("$url/movimientos/$original/reversos", ['clave_operacion' => (string) Str::uuid()])->assertSessionHasErrors('motivo');
        $this->post("$url/movimientos/$original/reversos", $this->motivo())->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee("Contrapartida de #$original")->assertSee('Revertido por #')
            ->assertSee('0.000000 KG')->assertDontSee("Revertir asiento #$original");
        $this->assertDatabaseHas('auditorias', ['tabla' => 'movimientos_inventario', 'origen' => 'WEB', 'accion' => 'REVERSO']);
    }

    private function crearInsumo(string $codigo = 'INS-01'): int
    {
        $categoria = DB::table('categorias_insumos')->first()?->id
            ?? DB::table('categorias_insumos')->insertGetId(['nombre' => 'Alimentos']);

        return DB::table('insumos')->insertGetId(['codigo' => $codigo] + $this->ficha($categoria));
    }

    private function motivo(): array
    {
        return ['motivo' => 'Corrección documentada', 'clave_operacion' => (string) Str::uuid()];
    }

    public function test_operador_consulta_sin_escribir(): void
    {
        $this->getJson(self::API.'/insumos')->assertUnauthorized();
        $this->ingresar('operador');
        $this->getJson(self::API.'/insumos')->assertOk();
        $this->postJson(self::API.'/insumos')->assertForbidden();
        $this->postJson(self::API.'/categorias')->assertForbidden();
        $insumo = $this->crearInsumo();
        $this->postJson(self::API."/insumos/$insumo/movimientos/1/reversos", $this->motivo())->assertForbidden();
    }

    public function test_facturador_no_accede_a_bodega(): void
    {
        $this->ingresar('facturador');
        $this->getJson(self::API.'/insumos')->assertForbidden();
    }
}
