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

    public function test_operador_consulta_sin_escribir(): void
    {
        $this->getJson(self::API.'/insumos')->assertUnauthorized();
        $this->ingresar('operador');
        $this->getJson(self::API.'/insumos')->assertOk();
        $this->postJson(self::API.'/insumos')->assertForbidden();
        $this->postJson(self::API.'/categorias')->assertForbidden();
    }

    public function test_facturador_no_accede_a_bodega(): void
    {
        $this->ingresar('facturador');
        $this->getJson(self::API.'/insumos')->assertForbidden();
    }
}
