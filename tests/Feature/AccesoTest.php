<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    private string $clave;

    private User $admin;

    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('select database() as destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        $this->clave = Str::random(24);
    }

    private function cuentas(): void
    {
        $this->admin = User::factory()->create(['rol_id' => Rol::where('codigo', 'administrador')->sole()->id, 'password' => $this->clave]);
        $this->operador = User::factory()->create(['password' => $this->clave]);
    }

    private function entrar(User $user): void
    {
        $this->post('/login', ['username' => $user->username, 'password' => $this->clave])->assertRedirect('/inicio');
        $this->assertAuthenticatedAs($user);
    }

    public function test_alta_inicial_unica_y_secreta(): void
    {
        foreach (['primero', 'segundo'] as $i => $nombre) {
            $this->artisan('bovicontrol:crear-admin')
                ->expectsQuestion('Nombre', $nombre)
                ->expectsQuestion('Usuario', strtoupper($nombre))
                ->expectsQuestion('Correo', "$nombre@example.test")
                ->expectsQuestion('Contraseña (mínimo 12 caracteres)', $this->clave)
                ->expectsQuestion('Repite la contraseña', $this->clave)
                ->assertExitCode($i);
        }
        $user = User::sole();
        $this->assertSame('primero', $user->username);
        $this->assertTrue(Hash::check($this->clave, $user->password));
        $this->assertSame('administrador', $user->rol->codigo);
        $this->assertDatabaseHas('auditorias', ['accion' => 'ALTA_USUARIO', 'origen' => 'SISTEMA', 'user_id' => null]);
    }

    public function test_operador_no_administra_y_puede_salir(): void
    {
        $this->cuentas();
        $this->get('/usuarios')->assertRedirect('/');
        $this->entrar($this->operador);
        $this->get('/inicio')->assertOk()->assertDontSee('Usuarios y auditoría');
        $this->get('/usuarios')->assertForbidden();
        $this->patch('/usuarios/'.$this->operador->id, ['rol_id' => $this->admin->rol_id, 'estado' => 1])->assertForbidden();
        $this->post('/usuarios')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertNotNull($this->operador->fresh()->ultimo_acceso_at);
        foreach (['LOGIN', 'LOGOUT'] as $accion) {
            $this->assertDatabaseHas('auditorias', ['accion' => $accion, 'user_id' => $this->operador->id, 'origen' => 'WEB']);
        }
    }

    public function test_administrador_gestiona_y_audita_sin_exponer_secretos(): void
    {
        $this->cuentas();
        $this->entrar($this->admin);
        $this->get('/usuarios')->assertOk()->assertSee($this->operador->username);
        $this->post('/usuarios', [
            'name' => 'María', 'username' => 'MARIA', 'email' => 'maria@example.test',
            'password' => $this->clave, 'password_confirmation' => $this->clave, 'rol_id' => $this->operador->rol_id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['username' => 'maria', 'created_by' => $this->admin->id]);
        $rol = Rol::where('codigo', 'facturador')->sole();
        $this->patch('/usuarios/'.$this->operador->id, ['rol_id' => $rol->id, 'estado' => 0])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $this->operador->id, 'rol_id' => $rol->id, 'estado' => 0]);
        $eventos = DB::table('auditorias')->where('registro_id', $this->operador->id)->get()->keyBy('accion');
        $this->assertSame($this->admin->id, $eventos['CAMBIO_ROL']->user_id);
        $this->assertSame($eventos['DESACTIVAR']->operacion_id, $eventos['CAMBIO_ROL']->operacion_id);
        $this->assertSame($this->operador->rol_id, json_decode($eventos['CAMBIO_ROL']->valores_anteriores)->rol_id);
        $this->assertSame($rol->id, json_decode($eventos['CAMBIO_ROL']->valores_nuevos)->rol_id);
        $json = DB::table('auditorias')->get()->toJson();
        foreach ([$this->clave, 'password', 'remember_token', 'maria@example.test'] as $secreto) {
            $this->assertStringNotContainsString($secreto, $json);
        }
    }

    public function test_protege_al_ultimo_administrador(): void
    {
        $this->cuentas();
        $this->entrar($this->admin);
        foreach ([[$this->admin->rol_id, 0], [$this->operador->rol_id, 1]] as [$rol, $estado]) {
            $this->patch('/usuarios/'.$this->admin->id, ['rol_id' => $rol, 'estado' => $estado])->assertSessionHasErrors('estado');
        }
        $this->assertTrue($this->admin->fresh()->can('administrar', User::class));
    }

    public function test_desactivar_y_reactivar_no_restaura_sesiones(): void
    {
        $this->cuentas();
        $this->entrar($this->operador);
        foreach ([0, 1] as $estado) {
            app(Acceso::class)->actualizar($this->admin, $this->operador, ['rol_id' => $this->operador->rol_id, 'estado' => $estado]);
        }
        Auth::forgetGuards();
        $this->get('/inicio')->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseHas('auditorias', ['accion' => 'SESION_REVOCADA']);
    }

    public function test_bloquea_cuentas_y_roles_inactivos(): void
    {
        $this->cuentas();
        $this->operador->estado = false;
        $this->operador->save();
        $this->admin->rol()->update(['estado' => 0]);
        foreach ([$this->admin, $this->operador] as $user) {
            $this->post('/login', ['username' => $user->username, 'password' => $this->clave])->assertSessionHasErrors('username');
            $this->assertGuest();
        }
        $this->assertSame(2, DB::table('auditorias')->where('accion', 'LOGIN_FALLIDO')->count());
    }

    public function test_login_exige_csrf_fuera_del_modo_de_pruebas(): void
    {
        $this->get('/')->assertOk()->assertSee('name="_token"', false);
        $this->app['env'] = 'local';
        try {
            $this->post('/login', ['username' => 'prueba', 'password' => $this->clave])->assertStatus(419);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_limite_de_intentos_y_contrasena_incorrecta(): void
    {
        $this->cuentas();
        $datos = ['username' => $this->operador->username, 'password' => Str::random(20)];
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', $datos)->assertSessionHasErrors('username');
        }
        $this->post('/login', $datos)->assertTooManyRequests();
        $this->assertGuest();
        $this->assertNull($this->operador->fresh()->ultimo_acceso_at);
        $this->assertStringNotContainsString($datos['password'], DB::table('auditorias')->get()->toJson());
    }
}
