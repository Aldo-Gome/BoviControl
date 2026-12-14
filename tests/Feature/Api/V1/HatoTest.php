<?php

namespace Tests\Feature\Api\V1;

use App\Models\Animal;
use App\Models\Rol;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HatoTest extends TestCase
{
    private const ANIMALES = '/api/v1/animales';

    private array $datos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        $this->datos = [
            'sexo' => 'H',
            'raza_id' => DB::table('razas')->insertGetId(['nombre' => 'Holstein']),
            'categoria_animal_id' => DB::table('categorias_animales')->insertGetId(['nombre' => 'General']),
            'proposito_productivo_id' => DB::table('propositos_productivos')->insertGetId(['nombre' => 'Leche']),
        ];
    }

    private function ingresar(string $rol = 'administrador'): User
    {
        $clave = Str::random(24);
        $actor = User::factory()->create(['rol_id' => Rol::where('codigo', $rol)->sole()->id, 'password' => $clave]);
        $token = $this->postJson('/api/v1/login', ['username' => $actor->username, 'password' => $clave])
            ->assertOk()->json('data.token');
        Auth::forgetGuards();
        $this->withToken($token);

        return $actor;
    }

    private function alta(string $arete, array $otros = []): int
    {
        $response = $this->postJson(self::ANIMALES, ['arete' => $arete] + $otros + $this->datos)
            ->assertCreated()->assertJsonPath('data.arete', $arete)->assertJsonMissingPath('data.created_by');
        $id = $response->json('data.id');
        $response->assertHeader('Location', url(self::ANIMALES.'/'.$id));

        return $id;
    }

    public function test_permisos_y_visibilidad_de_opciones(): void
    {
        $ruta = '/api/v1/catalogos/razas';
        $otro = DB::table('razas')->insertGetId(['nombre' => 'Inactiva', 'estado' => 0]);
        $this->getJson(self::ANIMALES)->assertUnauthorized();
        $this->getJson($ruta)->assertUnauthorized();
        $this->ingresar('facturador');
        $this->getJson(self::ANIMALES)->assertForbidden();
        $this->getJson($ruta)->assertForbidden();
        $this->ingresar('operador');
        $this->getJson($ruta)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'Holstein');
        $this->getJson("$ruta/$otro")->assertNotFound();
        $this->getJson("$ruta?estado=0")->assertJsonCount(0, 'data');
        $this->postJson($ruta)->assertForbidden();
        $this->patchJson("$ruta/$otro")->assertForbidden();
        $this->deleteJson("$ruta/$otro")->assertForbidden();
        $id = $this->alta('HN-100');
        $this->getJson(self::ANIMALES."/$id")->assertOk()->assertJsonPath('data.raza', 'Holstein');
        $this->patchJson(self::ANIMALES."/$id")->assertForbidden();
        $this->deleteJson(self::ANIMALES."/$id")->assertForbidden();
    }

    public function test_catalogos_alta_consulta_edicion_desactivacion_y_reactivacion(): void
    {
        $this->ingresar();
        $this->getJson('/api/v1/catalogos/users')->assertNotFound();
        foreach (['razas', 'categorias_animales', 'propositos_productivos'] as $tipo) {
            $ruta = "/api/v1/catalogos/$tipo";
            $datos = ['nombre' => 'Prueba'];
            if ($tipo === 'categorias_animales') {
                $datos += ['sexo_aplicable' => 'M', 'edad_minima_meses' => 2, 'edad_maxima_meses' => 10];
            }
            $alta = $this->postJson($ruta, $datos)->assertCreated()->assertJsonPath('data.estado', true);
            $uri = $ruta.'/'.$alta->json('data.id');
            $alta->assertHeader('Location', url($uri));
            $this->getJson($uri)->assertOk()->assertJson(['data' => $datos]);
            $this->postJson($ruta, $datos)->assertUnprocessable()->assertJsonValidationErrors('nombre');
            if ($tipo === 'categorias_animales') {
                $this->patchJson($uri, ['edad_minima_meses' => 10])->assertUnprocessable();
                $this->patchJson($uri, ['edad_maxima_meses' => null])->assertOk()->assertJsonPath('data.edad_maxima_meses', null);
            }
            $this->patchJson($uri, ['nombre' => 'Otra'])->assertOk()->assertJsonPath('data.nombre', 'Otra');
            $this->deleteJson($uri)->assertNoContent();
            $this->getJson("$ruta?buscar=otr&estado=0")->assertJsonCount(1, 'data')->assertJsonPath('data.0.estado', false);
            $this->patchJson($uri, ['estado' => true])->assertOk()->assertJsonPath('data.estado', true);
            $this->assertDatabaseHas('auditorias', ['tabla' => $tipo, 'accion' => 'DESACTIVAR', 'origen' => 'API']);
        }
    }

    public function test_edicion_parcial_filtros_y_clasificacion_historica(): void
    {
        $actor = $this->ingresar();
        $id = $this->alta('HN-001');
        $uri = self::ANIMALES."/$id";
        $this->patchJson($uri, ['arete' => 'X'])->assertUnprocessable()->assertJsonValidationErrors('arete');
        $this->patchJson($uri, [])->assertUnprocessable();
        $this->patchJson('/api/v1/catalogos/categorias_animales/'.$this->datos['categoria_animal_id'], ['sexo_aplicable' => 'M'])->assertConflict();
        $this->deleteJson('/api/v1/catalogos/razas/'.$this->datos['raza_id'])->assertNoContent();
        $this->postJson(self::ANIMALES, ['arete' => 'HN-002'] + $this->datos)->assertUnprocessable()->assertJsonValidationErrors('raza_id');
        $this->patchJson($uri, ['alias' => 'Luna', 'estado' => 'BAJA', 'updated_by' => 0, 'origen' => 'WEB'])
            ->assertOk()->assertJsonPath('data.estado', 'ACTIVO')->assertJsonPath('data.alias', 'Luna');
        $this->assertDatabaseHas('animales', ['id' => $id, 'updated_by' => $actor->id]);
        $this->assertDatabaseHas('auditorias', ['registro_id' => $id, 'tabla' => 'animales', 'accion' => 'ACTUALIZAR', 'origen' => 'API']);
        $this->getJson(self::ANIMALES.'?buscar=lun&estado=ACTIVO&'.http_build_query($this->datos))
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
        $this->getJson(self::ANIMALES.'?sexo=M')->assertJsonCount(0, 'data');
        $this->getJson(self::ANIMALES.'?page=0')->assertUnprocessable();
        DB::table('animales')->where('id', $id)->update(['estado' => 'VENDIDO']);
        $this->patchJson($uri, ['alias' => 'Sol'])->assertConflict();
        $this->deleteJson($uri, ['motivo' => 'Prueba'])->assertConflict();
    }

    public function test_categoria_asignada_permite_ampliar_limites_y_valida_la_fecha_corregida(): void
    {
        $this->ingresar();
        $ruta = '/api/v1/catalogos/categorias_animales';
        $categoria = $this->postJson($ruta, [
            'nombre' => 'Terneras', 'edad_minima_meses' => 0, 'edad_maxima_meses' => 6, 'sexo_aplicable' => 'H',
        ])->assertCreated()->json('data.id');
        $id = $this->alta('HN-100', ['categoria_animal_id' => $categoria]);
        $fecha = now('America/Tegucigalpa')->subMonthsNoOverflow(8)->toDateString();
        $this->patchJson(self::ANIMALES."/$id", ['fecha_nacimiento' => $fecha])
            ->assertUnprocessable()->assertJsonValidationErrors('categoria_animal_id');
        $this->patchJson("$ruta/$categoria", ['edad_maxima_meses' => 12])->assertOk();
        $this->patchJson(self::ANIMALES."/$id", ['fecha_nacimiento' => $fecha])->assertOk();
        $this->patchJson("$ruta/$categoria", ['edad_maxima_meses' => 6])->assertConflict();
    }

    public function test_paginacion_en_servidor(): void
    {
        $this->ingresar();
        foreach (range(1, 16) as $n) {
            DB::table('animales')->insert(['arete' => "TEST-$n"] + $this->datos);
            DB::table('razas')->insert(['nombre' => "TEST-$n"]);
        }
        foreach ([self::ANIMALES, '/api/v1/catalogos/razas'] as $ruta) {
            $this->getJson("$ruta?buscar=TEST&page=2")->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('meta.total', 16)->assertJsonPath('meta.current_page', 2);
        }
    }

    public function test_rechaza_autorreferencia_ciclo_indirecto_y_correcciones_incompatibles_con_crias(): void
    {
        $this->ingresar();
        $a = $this->alta('A');
        $b = $this->alta('B', ['madre_id' => $a, 'fecha_nacimiento' => '2020-01-01']);
        $c = $this->alta('C', ['madre_id' => $b]);
        $uri = self::ANIMALES."/$a";
        foreach (['madre_id' => $a, 'sexo' => 'M', 'fecha_nacimiento' => '2020-01-01'] as $campo => $valor) {
            $this->patchJson($uri, [$campo => $valor])->assertUnprocessable()->assertJsonValidationErrors($campo);
        }
        $this->patchJson($uri, ['madre_id' => $c])->assertUnprocessable()->assertJsonValidationErrors('progenitores');
        $this->assertNull(Animal::findOrFail($a)->madre_id);
        $this->patchJson(self::ANIMALES."/$c", ['madre_id' => $a])->assertOk()->assertJsonPath('data.madre', 'A');
    }

    private function ubicar(int $animal): int
    {
        $lote = DB::table('lotes')->insertGetId(['nombre' => 'Prueba', 'tipo' => 'CORRAL', 'capacidad' => 5]);

        return DB::table('historial_lotes')->insertGetId([
            'animal_id' => $animal, 'lote_id' => $lote, 'fecha_ingreso' => now('UTC')->subDay(),
        ]);
    }

    public function test_baja_cierra_ubicacion_con_la_misma_fecha_y_operacion_y_reserva_arete(): void
    {
        $admin = $this->ingresar();
        $id = $this->alta('HN-001');
        $intervalo = $this->ubicar($id);
        $uri = self::ANIMALES."/$id";
        $this->deleteJson($uri)->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->deleteJson($uri, ['motivo' => 'Retiro'])->assertNoContent();
        $this->getJson($uri)->assertNotFound();
        $this->postJson(self::ANIMALES, ['arete' => 'HN-001'] + $this->datos)->assertUnprocessable()->assertJsonValidationErrors('arete');
        $animal = DB::table('animales')->find($id);
        $this->assertSame('BAJA', $animal->estado);
        $this->assertSame($admin->id, $animal->deleted_by);
        $this->assertNotNull($animal->deleted_at);
        $this->assertDatabaseHas('historial_lotes', ['id' => $intervalo, 'fecha_salida' => $animal->deleted_at, 'motivo_salida' => 'Retiro', 'animal_abierto_id' => null]);
        $baja = DB::table('auditorias')->where('accion', 'BAJA')->sole();
        $this->assertSame('Retiro', json_decode($baja->valores_nuevos)->motivo);
        $this->assertDatabaseHas('auditorias', ['operacion_id' => $baja->operacion_id, 'accion' => 'CERRAR_UBICACION', 'origen' => 'API']);
    }

    public function test_fallo_de_segunda_auditoria_revierte_toda_la_baja(): void
    {
        $this->ingresar();
        $id = $this->alta('HN-001');
        $intervalo = $this->ubicar($id);
        $auditoria = $this->partialMock(Auditoria::class);
        $auditoria->shouldReceive('registrar')->once()->ordered()->passthru();
        $auditoria->shouldReceive('registrar')->once()->ordered()->andThrow(new \RuntimeException('Fallo simulado'));
        $this->deleteJson(self::ANIMALES."/$id", ['motivo' => 'Retiro'])->assertServerError();
        $this->assertDatabaseHas('animales', ['id' => $id, 'estado' => 'ACTIVO', 'deleted_at' => null]);
        $this->assertDatabaseHas('historial_lotes', ['id' => $intervalo, 'fecha_salida' => null]);
        $this->assertDatabaseMissing('auditorias', ['accion' => 'CERRAR_UBICACION']);
    }
}
