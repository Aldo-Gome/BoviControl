<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Rol;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class LotesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
    }

    private function ingresar(string $rol, bool $api = true): User
    {
        $clave = Str::random(32);
        $actor = User::factory()->create(['rol_id' => Rol::where('codigo', $rol)->sole()->id, 'password' => $clave]);
        $credenciales = ['username' => $actor->username, 'password' => $clave];
        if ($api) {
            $this->withToken($this->postJson('/api/v1/login', $credenciales)->assertOk()->json('data.token'));
        } else {
            $this->post('/login', $credenciales)->assertRedirect('/inicio');
        }

        return $actor;
    }

    private function animales(): array
    {
        $datos = [
            'raza_id' => DB::table('razas')->insertGetId(['nombre' => 'Prueba']),
            'categoria_animal_id' => DB::table('categorias_animales')->insertGetId(['nombre' => 'General']),
            'proposito_productivo_id' => DB::table('propositos_productivos')->insertGetId(['nombre' => 'Prueba']),
            'sexo' => 'H',
        ];

        return [
            DB::table('animales')->insertGetId(['arete' => 'AA-010'] + $datos),
            DB::table('animales')->insertGetId(['arete' => 'AA-011'] + $datos),
        ];
    }

    private function lote(string $nombre = 'Norte', int $capacidad = 1): int
    {
        return DB::table('lotes')->insertGetId(['nombre' => $nombre, 'tipo' => 'POTRERO', 'capacidad' => $capacidad]);
    }

    public function test_api_administra_lotes_y_preserva_historial_de_ocupacion(): void
    {
        $actor = $this->ingresar('administrador');
        [$a, $b] = $this->animales();
        $origen = $this->postJson('/api/v1/lotes', ['nombre' => 'Norte', 'tipo' => 'POTRERO', 'capacidad' => 1])
            ->assertCreated()->assertJsonPath('data.ocupacion', 0)->json('data.id');
        $destino = $this->lote('Sur', 2);
        $url = "/api/v1/animales/$a/ubicaciones";
        $creado = $this->postJson($url, ['lote_id' => $origen])->assertCreated();
        $this->getJson($creado->headers->get('Location'))->assertOk()->assertJsonPath('data.lote', 'Norte');
        $this->getJson("/api/v1/animales/$b/ubicaciones/".$creado->json('data.id'))->assertNotFound();
        $this->postJson("/api/v1/animales/$b/ubicaciones", ['lote_id' => $origen])->assertConflict();
        $this->postJson($url, ['lote_id' => $destino])->assertConflict();
        $this->deleteJson("/api/v1/lotes/$origen")->assertConflict();
        $this->patchJson("/api/v1/lotes/$origen", ['estado' => false])->assertConflict();
        $this->postJson($url, ['lote_id' => $destino, 'origen_id' => $origen])->assertUnprocessable();
        $this->postJson($url, ['lote_id' => $destino, 'origen_id' => $origen, 'motivo' => 'Rotación'])
            ->assertCreated()->assertJsonPath('data.lote_id', $destino);
        $cambios = $this->getJson($url)->assertOk()->assertJsonPath('meta.total', 2)->json('data');
        $this->assertSame($cambios[0]['fecha_ingreso'], $cambios[1]['fecha_salida']);
        $this->assertSame('Rotación', $cambios[1]['motivo_salida']);
        $this->assertNull($cambios[0]['fecha_salida']);
        $this->postJson("/api/v1/animales/$b/ubicaciones", ['lote_id' => $destino])->assertCreated();
        $this->patchJson("/api/v1/lotes/$destino", ['capacidad' => 1])->assertConflict();
        $this->getJson('/api/v1/lotes?buscar=Su&estado=1&tipo=POTRERO')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.ocupacion', 2);
        $this->patchJson("/api/v1/lotes/$origen", ['estado' => false])->assertOk()->assertJsonPath('data.estado', false);
        $this->deleteJson("/api/v1/lotes/$origen")->assertNoContent();
        $this->getJson("/api/v1/lotes/$origen")->assertNotFound();
        $this->getJson($url)->assertJsonPath('data.1.lote', 'Norte');

        $this->deleteJson("/api/v1/animales/$a", ['motivo' => 'Retiro'])->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.motivo_salida', 'Retiro');
        $this->getJson("/api/v1/lotes/$destino")->assertJsonPath('data.ocupacion', 1);
        $this->assertSame(0, Animal::withTrashed()->findOrFail($a)->ubicaciones()->whereNull('fecha_salida')->count());
        $operacion = DB::table('auditorias')->where('accion', 'TRASLADAR')->sole()->operacion_id;
        $this->assertDatabaseHas('auditorias', [
            'operacion_id' => $operacion, 'accion' => 'CERRAR_UBICACION', 'origen' => 'API', 'user_id' => $actor->id,
        ]);
    }

    public function test_operador_registra_movimiento_desde_blade_y_no_administra_lotes(): void
    {
        $this->get('/lotes')->assertRedirect();
        $this->ingresar('operador', false);
        [$a] = $this->animales();
        $norte = $this->lote();
        $sur = $this->lote('Sur');
        $url = "/hato/$a/ubicaciones";
        $this->get('/inicio')->assertSee('Potreros y corrales');
        $this->get('/lotes?tipo=POTRERO')->assertOk()->assertSee('Norte')->assertDontSee('Nuevo lote');
        $this->post('/lotes', [])->assertForbidden();
        $this->get($url)->assertOk()->assertSee('Registrar ingreso');
        $this->post($url, ['lote_id' => $norte])->assertRedirect($url);
        $this->get("/lotes/$norte")->assertSee('Ocupación 1/1')->assertSee('AA-010');
        $this->post($url, ['lote_id' => $sur, 'origen_id' => $norte, 'motivo' => 'Rotación'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Ubicación actual: Sur')->assertSee('Rotación');
        $this->assertDatabaseHas('auditorias', ['accion' => 'TRASLADAR', 'origen' => 'WEB']);
    }

    public function test_facturador_no_accede_a_lotes_ni_movimientos(): void
    {
        $this->getJson('/api/v1/lotes')->assertUnauthorized();
        $this->ingresar('facturador');
        [$a] = $this->animales();
        $this->getJson('/api/v1/lotes')->assertForbidden();
        $this->postJson("/api/v1/animales/$a/ubicaciones", ['lote_id' => $this->lote()])->assertForbidden();
    }

    public function test_traslado_revierte_si_falla_la_auditoria(): void
    {
        $this->ingresar('administrador');
        [$a] = $this->animales();
        $origen = $this->lote();
        $destino = $this->lote('Sur');
        $url = "/api/v1/animales/$a/ubicaciones";
        $this->postJson($url, ['lote_id' => $origen])->assertCreated();
        $auditoria = $this->partialMock(Auditoria::class);
        $auditoria->shouldReceive('registrar')->once()->ordered()->passthru();
        $auditoria->shouldReceive('registrar')->once()->ordered()->andThrow(new RuntimeException('Fallo de prueba'));
        $this->postJson($url, ['lote_id' => $destino, 'origen_id' => $origen, 'motivo' => 'Rotación'])->assertServerError();
        $this->assertDatabaseHas('historial_lotes', ['animal_id' => $a, 'lote_id' => $origen, 'fecha_salida' => null]);
        $this->assertDatabaseMissing('historial_lotes', ['animal_id' => $a, 'lote_id' => $destino]);
        $this->assertDatabaseMissing('auditorias', ['accion' => 'CERRAR_UBICACION']);
    }
}
