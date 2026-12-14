<?php

namespace Tests\Feature\Api\V1;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    private User $admin;

    private string $clave;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        $this->clave = Str::random(24);
        $this->admin = $this->crear('administrador');
    }

    private function crear(string $rol): User
    {
        return User::factory()->create([
            'rol_id' => Rol::where('codigo', $rol)->sole()->id,
            'password' => $this->clave,
        ]);
    }

    private function token(User $user): string
    {
        return $this->postJson('/api/v1/login', ['username' => $user->username, 'password' => $this->clave])
            ->assertOk()->json('data.token');
    }

    private function usar(string $token): void
    {
        Auth::forgetGuards();
        $this->withToken($token);
    }

    public function test_v03_administracion_exclusiva_y_roles_insuficientes(): void
    {
        $this->get('/api/v1/usuarios')->assertUnauthorized();
        $this->get('/api/v1/roles')->assertUnauthorized();
        $this->patchJson('/api/v1/me/clave')->assertUnauthorized();
        foreach (['operador', 'facturador'] as $rol) {
            $usuario = $this->crear($rol);
            $this->usar($this->token($usuario));
            $this->getJson('/api/v1/usuarios')->assertForbidden();
            $this->getJson('/api/v1/usuarios/'.$this->admin->id)->assertForbidden();
            $this->postJson('/api/v1/usuarios')->assertForbidden();
            $this->patchJson('/api/v1/usuarios/'.$usuario->id, ['rol_id' => $this->admin->rol_id])->assertForbidden();
            $this->getJson('/api/v1/roles')->assertForbidden();
            $this->getJson('/api/v1/roles/administrador')->assertForbidden();
            $this->assertSame($rol, $usuario->fresh()->rol->codigo);
        }
        $this->assertDatabaseMissing('auditorias', ['accion' => 'CAMBIO_ROL']);
    }

    public function test_v03_ultimo_administrador_conserva_su_acceso(): void
    {
        $token = $this->token($this->admin);
        $this->usar($token);
        $uri = '/api/v1/usuarios/'.$this->admin->id;
        $this->patchJson($uri, ['estado' => false])->assertConflict()->assertJsonValidationErrors('estado');
        $this->patchJson($uri, ['rol_id' => Rol::where('codigo', 'operador')->sole()->id])->assertConflict();
        $this->usar($token);
        $this->getJson($uri)->assertOk()->assertJsonPath('data.estado', true)->assertJsonPath('data.rol.codigo', 'administrador');
        $this->assertDatabaseMissing('auditorias', ['accion' => 'DESACTIVAR']);
    }

    public function test_alta_normalizada_detalle_roles_y_validacion(): void
    {
        $this->usar($this->token($this->admin));
        $this->getJson('/api/v1/roles')->assertOk()->assertJsonCount(3, 'data');
        $rol = $this->getJson('/api/v1/roles/operador')->assertOk()->assertJsonPath('data.codigo', 'operador')->json('data');
        $this->getJson('/api/v1/roles/inexistente')->assertNotFound();
        $datos = [
            'username' => 'FINCA_01', 'name' => 'Cuenta de finca', 'email' => 'FINCA@EXAMPLE.TEST',
            'password' => $this->clave, 'password_confirmation' => $this->clave,
            'rol_id' => $rol['id'], 'estado' => false, 'created_by' => 0,
        ];
        $alta = $this->postJson('/api/v1/usuarios', $datos)->assertCreated();
        $id = $alta->json('data.id');
        $uri = '/api/v1/usuarios/'.$id;
        $alta->assertHeader('Location', url($uri));
        $this->getJson($uri)->assertOk()->assertExactJson(['data' => [
            'id' => $id, 'name' => 'Cuenta de finca', 'username' => 'finca_01',
            'email' => 'finca@example.test', 'estado' => true, 'rol' => $rol,
        ]]);
        $this->assertDatabaseHas('users', ['id' => $id, 'created_by' => $this->admin->id]);
        $this->assertDatabaseHas('auditorias', ['registro_id' => $id, 'accion' => 'ALTA_USUARIO', 'origen' => 'API']);
        $this->postJson('/api/v1/usuarios', $datos)->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);
        $this->patchJson($uri, [])->assertUnprocessable();
        $this->patchJson($uri, ['estado' => true, 'password' => $this->clave])->assertUnprocessable();
        $this->getJson('/api/v1/usuarios/0')->assertNotFound();
        $this->assertStringNotContainsString($this->clave, DB::table('auditorias')->get()->toJson());
    }

    public function test_v03_cambio_parcial_revoca_token_y_desactivacion_impide_ingreso(): void
    {
        $user = $this->crear('operador');
        $anterior = $this->token($user);
        $admin = $this->token($this->admin);
        $this->usar($admin);
        $uri = '/api/v1/usuarios/'.$user->id;
        $rol = Rol::where('codigo', 'facturador')->sole();
        $this->patchJson($uri, ['rol_id' => $rol->id])->assertOk()->assertJsonPath('data.rol.codigo', 'facturador')->assertJsonPath('data.estado', true);
        $this->usar($anterior);
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $nuevo = $this->token($user);
        $this->usar($admin);
        $this->patchJson($uri, ['estado' => false])->assertOk()->assertJsonPath('data.estado', false)->assertJsonPath('data.rol.codigo', 'facturador');
        $this->postJson('/api/v1/login', ['username' => $user->username, 'password' => $this->clave])->assertUnauthorized();
        $this->patchJson($uri, ['estado' => true])->assertOk();
        $this->usar($nuevo);
        $this->getJson('/api/v1/me')->assertUnauthorized();
        foreach (['CAMBIO_ROL', 'DESACTIVAR', 'ACTIVAR'] as $accion) {
            $this->assertDatabaseHas('auditorias', ['accion' => $accion, 'user_id' => $this->admin->id, 'registro_id' => $user->id, 'origen' => 'API']);
        }
    }

    public function test_consulta_web_y_api_aplican_filtros_y_paginacion(): void
    {
        User::factory()->count(16)->create(['name' => 'Equipo ordeño', 'estado' => false]);
        $busqueda = '?buscar=Equipo&rol=operador&estado=0';
        $this->post('/login', ['username' => $this->admin->username, 'password' => $this->clave])->assertRedirect('/inicio');
        $this->get('/usuarios'.$busqueda)->assertOk()->assertSee('16 cuentas')->assertSee('Siguiente');
        $this->get('/usuarios/'.$this->admin->id)->assertOk()->assertSee($this->admin->email);
        $this->usar($this->token($this->admin));
        $this->getJson('/api/v1/usuarios'.$busqueda)->assertOk()->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)->assertJsonStructure(['links' => ['next']]);
        $this->getJson('/api/v1/usuarios'.$busqueda.'&page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.estado', false);
        $this->getJson('/api/v1/usuarios?estado=5')->assertUnprocessable();
    }

    public function test_clave_web_cierra_sesion_y_revoca_bearer(): void
    {
        $user = $this->crear('operador');
        $token = $this->token($user);
        $this->post('/login', ['username' => $user->username, 'password' => $this->clave])->assertRedirect('/inicio');
        $this->get('/inicio')->assertSee('Cambiar mi contraseña');
        $nueva = Str::random(24);
        $datos = ['current_password' => $this->clave, 'password' => $nueva, 'password_confirmation' => $nueva];
        $this->patch('/mi-cuenta/clave', ['password_confirmation' => ''] + $datos)->assertSessionHasErrors('password');
        $this->patch('/mi-cuenta/clave', $datos)->assertRedirect('/');
        $this->assertGuest();
        $this->assertTrue(Hash::check($nueva, $user->fresh()->password));
        $this->usar($token);
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertDatabaseHas('auditorias', ['accion' => 'CAMBIO_CLAVE', 'origen' => 'WEB', 'user_id' => $user->id]);
    }

    public function test_rechaza_rol_inactivo_y_credenciales_en_la_url(): void
    {
        $usuario = $this->crear('operador');
        $rol = Rol::where('codigo', 'facturador')->sole();
        $rol->estado = false;
        $rol->save();
        $this->usar($this->token($this->admin));
        $this->patchJson('/api/v1/usuarios/'.$usuario->id, ['rol_id' => $rol->id])
            ->assertUnprocessable()->assertJsonValidationErrors('rol_id');
        $this->assertSame($usuario->rol_id, $usuario->fresh()->rol_id);
        $this->patchJson('/api/v1/me/clave?current_password=ignorado&password=ignorado')
            ->assertUnprocessable()->assertJsonValidationErrors(['current_password', 'password']);
        $this->postJson('/api/v1/usuarios?password=ignorado&password_confirmation=ignorado')
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseMissing('auditorias', ['accion' => 'CAMBIO_CLAVE']);
    }
}
