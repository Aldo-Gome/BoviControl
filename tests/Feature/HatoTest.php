<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Rol;
use App\Models\User;
use App\Services\Auditoria;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HatoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('select database() as destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        $this->travelTo(now('America/Tegucigalpa')->setDate(2026, 12, 12)->setTime(23, 30));
    }

    private function ingresar(string $codigo): User
    {
        $clave = Str::random(24);
        $user = User::factory()->create(['rol_id' => Rol::where('codigo', $codigo)->sole()->id, 'password' => $clave]);
        $this->post('/login', ['username' => $user->username, 'password' => $clave])->assertRedirect('/inicio');

        return $user;
    }

    private function datos(): array
    {
        return [
            'arete' => 'HN-001', 'sexo' => 'H',
            'raza_id' => DB::table('razas')->insertGetId(['nombre' => 'Holstein']),
            'proposito_productivo_id' => DB::table('propositos_productivos')->insertGetId(['nombre' => 'Leche']),
            'categoria_animal_id' => DB::table('categorias_animales')->insertGetId(['nombre' => 'General']),
        ];
    }

    public function test_restricciones_de_acceso(): void
    {
        $this->get('/hato')->assertRedirect('/');
        $this->ingresar('facturador');
        $this->get('/hato')->assertForbidden();
        $this->post('/hato')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->ingresar('operador');
        $this->get('/inicio')->assertSee('Hato y animales');
        $this->get('/hato/nuevo')->assertSee('Faltan opciones');
        $this->get('/hato/catalogos')->assertForbidden();
        $this->post('/hato/catalogos/razas')->assertForbidden();
        $this->patch('/hato/catalogos/razas/1')->assertForbidden();
    }

    public function test_ficha_edicion_catalogos_y_baja_desde_blade(): void
    {
        $admin = $this->ingresar('administrador');
        $datos = $this->datos();
        $this->post('/hato', $datos)->assertRedirect('/hato');
        $animal = Animal::sole();
        $uri = "/hato/$animal->id";
        $this->get($uri)->assertOk()->assertSee('Editar ficha')->assertSee('Dar de baja');
        $this->get("$uri/editar")->assertOk()->assertSee('HN-001')->assertDontSee('name="arete"', false);
        $this->patch($uri, ['arete' => 'Otra'])->assertSessionHasErrors('arete');
        $this->patch($uri, ['alias' => 'Luna'])->assertRedirect($uri);
        $this->get('/hato?buscar=lun&sexo=H')->assertSee('Luna');
        $this->get('/hato?sexo=M')->assertDontSee('Luna');
        $this->patch('/hato/catalogos/razas/'.$datos['raza_id'], ['nombre' => 'Nueva'])->assertSessionHasNoErrors();
        $this->get('/hato/catalogos?buscar=Nue')->assertOk()->assertSee('Editar Nueva')->assertDontSee('Editar Leche');
        $this->get($uri)->assertSee('Nueva');
        $this->delete($uri)->assertSessionHasErrors('motivo');
        $this->delete($uri, ['motivo' => 'Retiro'])->assertRedirect('/hato');
        $this->get($uri)->assertNotFound();
        $this->assertDatabaseHas('auditorias', ['origen' => 'WEB', 'accion' => 'BAJA', 'user_id' => $admin->id]);
    }

    public function test_operador_solo_consulta_la_ficha_existente(): void
    {
        $this->ingresar('operador');
        $this->post('/hato', $this->datos())->assertRedirect('/hato');
        $uri = '/hato/'.Animal::sole()->id;
        $this->get($uri)->assertOk()->assertDontSee('Editar ficha')->assertDontSee('Dar de baja');
        $this->get("$uri/editar")->assertForbidden();
        $this->patch($uri, ['alias' => 'Luna'])->assertForbidden();
        $this->delete($uri, ['motivo' => 'Retiro'])->assertForbidden();
    }

    public function test_catalogos_y_activacion(): void
    {
        $admin = $this->ingresar('administrador');
        $this->get('/hato/catalogos')->assertOk();
        $this->post('/hato/catalogos/users', ['nombre' => 'X'])->assertNotFound();
        $this->post('/hato/catalogos/razas', ['nombre' => 'Brahman'])->assertSessionHasNoErrors();
        $this->post('/hato/catalogos/propositos_productivos', ['nombre' => 'Carne'])->assertSessionHasNoErrors();
        $categoria = ['nombre' => 'Ternera', 'sexo_aplicable' => 'H', 'edad_minima_meses' => 0, 'edad_maxima_meses' => 12];
        $this->post('/hato/catalogos/categorias_animales', $categoria)->assertSessionHasNoErrors();
        $this->get('/hato/nuevo')->assertOk()->assertSee('Ternera')->assertSee('Carne');
        $this->get('/hato/catalogos')->assertOk()->assertSee('Brahman');
        $id = DB::table('razas')->sole()->id;
        foreach ([0, 1] as $estado) {
            $this->patch("/hato/catalogos/razas/$id", ['estado' => $estado])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('razas', ['id' => $id, 'estado' => $estado, 'updated_by' => $admin->id]);
        }
        $this->assertDatabaseHas('auditorias', ['tabla' => 'razas', 'accion' => 'DESACTIVAR', 'user_id' => $admin->id]);
        $this->post('/hato/catalogos/razas', ['nombre' => 'brahman'])->assertSessionHasErrors('nombre');
        $this->post('/hato/catalogos/categorias_animales', ['edad_minima_meses' => 12] + $categoria)->assertSessionHasErrors('edad_maxima_meses');
    }

    public function test_alta_consulta_y_auditoria(): void
    {
        $actor = $this->ingresar('operador');
        $datos = $this->datos();
        $this->post('/hato', $datos)->assertRedirect('/hato');
        $madre = Animal::sole();
        $this->post('/hato', ['arete' => 'HN-002', 'sexo' => 'M'] + $datos)->assertRedirect('/hato');
        $padre = Animal::where('arete', 'HN-002')->sole();
        $this->get('/hato/nuevo')->assertSee('HN-001')->assertSee('HN-002');
        $this->post('/hato', [
            'arete' => 'HN-003', 'alias' => 'Estrella', 'peso_inicial_kg' => '32.123456',
            'madre_id' => $madre->id, 'padre_id' => $padre->id, 'estado' => 'VENDIDO',
            'created_by' => 0, 'password' => 'dato-ajeno',
        ] + $datos)->assertRedirect('/hato');
        $cria = Animal::where('arete', 'HN-003')->sole();
        $this->assertSame('ACTIVO', $cria->estado);
        $this->assertSame($actor->id, $cria->created_by);
        $this->get('/hato?buscar=Estrella')->assertOk()->assertSee('HN-003')->assertSee('Estrella');
        $this->get("/hato/$cria->id")->assertOk()->assertSee('32.12 kg')->assertSee('HN-001')->assertSee('HN-002');
        $this->assertSame('32.123456', $cria->peso_inicial_kg);
        $this->get('/hato?buscar=HN-001')->assertDontSee('Estrella');
        $evento = DB::table('auditorias')->where('registro_id', $cria->id)->where('tabla', 'animales')->sole();
        $this->assertSame('HATO', $evento->modulo);
        $this->assertSame($actor->id, $evento->user_id);
        $this->assertStringNotContainsString('dato-ajeno', $evento->valores_nuevos);
    }

    public function test_limites_de_edad_sexo_y_fecha_local(): void
    {
        $this->ingresar('operador');
        $datos = $this->datos();
        DB::table('categorias_animales')->where('id', $datos['categoria_animal_id'])
            ->update(['sexo_aplicable' => 'H', 'edad_minima_meses' => 6, 'edad_maxima_meses' => 12]);
        foreach ([['sexo' => 'M'], ['fecha_nacimiento' => '2026-06-13'], ['fecha_nacimiento' => '2025-12-12']] as $cambio) {
            $this->post('/hato', $cambio + $datos)->assertSessionHasErrors('categoria_animal_id');
        }
        $this->post('/hato', ['fecha_nacimiento' => '2026-12-13'] + $datos)->assertSessionHasErrors('fecha_nacimiento');
        $this->post('/hato', ['fecha_nacimiento' => '2026-06-12'] + $datos)->assertRedirect('/hato');
        $this->assertDatabaseCount('animales', 1);
    }

    public function test_arete_permanente_progenitores_y_catalogos_inactivos(): void
    {
        $admin = $this->ingresar('administrador');
        $datos = $this->datos();
        $this->post('/hato', ['fecha_nacimiento' => '2025-01-01'] + $datos)->assertRedirect('/hato');
        $id = Animal::sole()->id;
        $cria = ['arete' => 'HN-002'] + $datos;
        $this->post('/hato', ['padre_id' => $id] + $cria)->assertSessionHasErrors('padre_id');
        $this->post('/hato', ['madre_id' => $id, 'fecha_nacimiento' => '2024-12-31'] + $cria)->assertSessionHasErrors('madre_id');
        $this->post('/hato', ['madre_id' => $id + 1] + $cria)->assertSessionHasErrors('madre_id');
        foreach (['0', '-1', '1.1234567'] as $peso) {
            $this->post('/hato', ['peso_inicial_kg' => $peso] + $cria)->assertSessionHasErrors('peso_inicial_kg');
        }
        DB::table('animales')->where('id', $id)->update(['estado' => 'BAJA', 'deleted_at' => now(), 'deleted_by' => $admin->id]);
        $this->post('/hato', $datos)->assertSessionHasErrors('arete');
        DB::table('razas')->where('id', $datos['raza_id'])->update(['estado' => 0]);
        $this->post('/hato', $cria)->assertSessionHasErrors('raza_id');
        $this->assertSame(1, DB::table('auditorias')->where('modulo', 'HATO')->count());
    }

    public function test_revierte_alta_si_falla_auditoria(): void
    {
        $this->ingresar('operador');
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new \RuntimeException('Fallo simulado'));
        $this->post('/hato', $this->datos())->assertServerError();
        $this->assertDatabaseCount('animales', 0);
    }

    public function test_v02_restricciones_mysql(): void
    {
        $datos = $this->datos();
        DB::table('animales')->insert($datos);
        foreach ([1452 => ['raza_id' => 0], 1062 => ['arete' => 'HN-001'], 1048 => ['sexo' => null], 3819 => ['peso_inicial_kg' => 0]] as $codigo => $cambio) {
            try {
                DB::table('animales')->insert($cambio + ['arete' => 'HN-002'] + $datos);
                $this->fail('MySQL aceptó un registro inválido');
            } catch (QueryException $error) {
                $this->assertSame($codigo, $error->errorInfo[1]);
            }
        }
    }
}
