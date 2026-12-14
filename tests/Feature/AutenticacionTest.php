<?php

namespace Tests\Feature;

use App\Http\Requests\CambiarClaveRequest;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso;
use App\Services\Auditoria;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    private User $usuario;

    private string $clave;

    private const CLAVE = '/api/v1/prueba-clave';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        $this->clave = Str::random(24);
        $this->usuario = User::factory()->create(['password' => $this->clave]);

        // El cambio de contraseña se publicará en 9b.
        Route::middleware(['api', 'api.privada'])->patch(self::CLAVE, function (CambiarClaveRequest $request, Acceso $acceso) {
            $acceso->cambiarClave($request->user(), $request->validated());

            return response()->noContent();
        });
    }

    private function credenciales(): array
    {
        return ['username' => $this->usuario->username, 'password' => $this->clave];
    }

    private function emitir(): string
    {
        return $this->postJson('/api/v1/login', $this->credenciales())->assertOk()->json('data.token');
    }

    public function test_login_y_perfil_comparten_campos_publicos_sin_exponer_secretos(): void
    {
        $this->freezeSecond();
        $perfil = [
            'id' => $this->usuario->id,
            'name' => $this->usuario->name,
            'username' => $this->usuario->username,
            'rol' => ['codigo' => 'operador', 'nombre' => $this->usuario->rol->nombre],
        ];
        $login = $this->postJson('/api/v1/login', $this->credenciales())
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertCookieMissing(config('session.cookie'));
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $login->assertExactJson(['data' => [
            'token' => $token, 'token_type' => 'Bearer',
            'expires_at' => now()->addHours(2)->toISOString(), 'user' => $perfil,
        ]]);

        $this->withToken($token)->get('/api/v1/me?user_id=999')
            ->assertOk()->assertExactJson(['data' => $perfil])
            ->assertHeader('Cache-Control', 'no-store, private');
        Auth::forgetGuards();
        $this->post('/api/v1/logout', ['user_id' => 999])->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_exige_credenciales_en_el_cuerpo_y_logout_exige_token(): void
    {
        $this->post('/api/v1/login?username=ignorado&password=ignorado')
            ->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
        $this->post('/api/v1/logout')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_auditoria_usa_el_grupo_de_ruta_y_datos_del_servidor(): void
    {
        $falso = ['origen' => 'SISTEMA', 'user_id' => 999, 'accion' => 'OTRA', 'operacion_id' => (string) Str::uuid()];
        $this->withHeaders(['X-Origen' => 'SISTEMA', 'X-Operacion-Id' => $falso['operacion_id']]);
        $this->post('/login', $this->credenciales() + $falso)->assertRedirect('/inicio');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $token = $this->postJson('/api/v1/login', $this->credenciales() + $falso)->assertOk()->json('data.token');
        $eventos = DB::table('auditorias')->orderBy('id')->get();
        $this->assertSame(['WEB', 'API'], $eventos->pluck('origen')->all());
        foreach ($eventos as $evento) {
            $this->assertSame('LOGIN', $evento->accion);
            $this->assertSame($this->usuario->id, $evento->user_id);
            $this->assertSame($this->usuario->id, $evento->registro_id);
            $this->assertTrue(Str::isUuid($evento->operacion_id));
            $this->assertNotSame($falso['operacion_id'], $evento->operacion_id);
        }
        $this->assertNotSame($eventos[0]->operacion_id, $eventos[1]->operacion_id);
        $this->assertStringNotContainsString($this->clave, $eventos->toJson());
        $this->assertStringNotContainsString($token, $eventos->toJson());
    }

    public function test_cierre_individual_y_vencimiento_desde_emision(): void
    {
        $this->freezeSecond();
        $uno = $this->emitir();
        $dos = $this->emitir();
        $this->assertNotNull($this->usuario->fresh()->ultimo_acceso_at);
        $this->assertTrue($this->usuario->tokens()->first()->expires_at->equalTo(now()->addHours(2)));
        $this->withToken($uno)->postJson('/api/v1/logout')->assertNoContent();
        $this->assertDatabaseHas('auditorias', ['accion' => 'LOGOUT', 'origen' => 'API', 'user_id' => $this->usuario->id]);
        Auth::forgetGuards();
        $this->withToken($uno)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/logout')->assertUnauthorized();
        $this->travel(7199)->seconds();
        $this->withToken($dos)->getJson('/api/v1/me')->assertOk();
        Auth::forgetGuards();
        $this->travel(1)->second();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_ingresos_denegados_son_genericos_y_auditados(): void
    {
        $this->postJson('/api/v1/login', ['password' => Str::random(24)] + $this->credenciales())->assertUnauthorized();
        $this->usuario->estado = false;
        $this->usuario->save();
        $this->postJson('/api/v1/login', $this->credenciales())->assertUnauthorized();
        $this->usuario->estado = true;
        $this->usuario->save();
        $this->usuario->rol()->update(['estado' => 0]);
        $this->postJson('/api/v1/login', $this->credenciales())->assertUnauthorized();
        $this->assertNull($this->usuario->fresh()->ultimo_acceso_at);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertSame(3, DB::table('auditorias')->where(['origen' => 'API', 'accion' => 'LOGIN_FALLIDO'])->whereNull('user_id')->count());
    }

    public static function causas(): array
    {
        return [['rol'], ['estado'], ['clave']];
    }

    #[DataProvider('causas')]
    public function test_revoca_sesiones_y_todos_los_tokens_de_la_cuenta(string $causa): void
    {
        $admin = User::factory()->create(['rol_id' => Rol::where('codigo', 'administrador')->sole()->id, 'password' => Str::random(24)]);
        $ajeno = $admin->createToken('otro')->plainTextToken;
        $tokens = [$this->emitir(), $this->emitir()];
        $this->post('/login', $this->credenciales())->assertRedirect('/inicio');
        $acceso = app(Acceso::class);
        if ($causa === 'clave') {
            $nueva = Str::random(24);
            $this->withToken($tokens[0])->patchJson(self::CLAVE, [
                'current_password' => $this->clave, 'password' => $nueva, 'password_confirmation' => $nueva,
            ])->assertNoContent();
            $this->assertTrue(Hash::check($nueva, $this->usuario->fresh()->password));
            $this->assertDatabaseHas('auditorias', ['accion' => 'CAMBIO_CLAVE', 'origen' => 'API', 'valores_nuevos' => null, 'valores_anteriores' => null]);
            $this->postJson('/api/v1/login', $this->credenciales())->assertUnauthorized();
        } elseif ($causa === 'rol') {
            $acceso->actualizar($admin, $this->usuario, ['rol_id' => Rol::where('codigo', 'facturador')->sole()->id, 'estado' => 1]);
        } else {
            foreach ([0, 1] as $estado) {
                $acceso->actualizar($admin, $this->usuario, ['rol_id' => $this->usuario->rol_id, 'estado' => $estado]);
            }
        }
        $this->assertSame(0, $this->usuario->tokens()->count());
        Auth::forgetGuards();
        $this->get('/inicio')->assertRedirect('/');
        foreach ($tokens as $token) {
            Auth::forgetGuards();
            $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        }
        Auth::forgetGuards();
        $this->withToken($ajeno)->getJson('/api/v1/me')->assertOk();
    }

    public function test_clave_actual_incorrecta_no_revoca_ni_modifica(): void
    {
        $nueva = Str::random(24);
        $this->withToken($this->emitir())->patchJson(self::CLAVE, [
            'current_password' => Str::random(24), 'password' => $nueva, 'password_confirmation' => $nueva,
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertSame($this->usuario->password, $this->usuario->fresh()->password);
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseMissing('auditorias', ['accion' => 'CAMBIO_CLAVE']);
    }

    public function test_no_emite_con_una_lectura_anterior_a_una_revocacion(): void
    {
        $admin = User::factory()->create(['rol_id' => Rol::where('codigo', 'administrador')->sole()->id, 'password' => Str::random(24)]);
        $pendiente = true;
        // Intercalar una revocación tras la primera lectura sin tocar el modelo ya leído.
        User::retrieved(function (User $leido) use (&$pendiente, $admin) {
            if (! $pendiente || ! $leido->is($this->usuario)) {
                return;
            }
            $pendiente = false;
            foreach ([0, 1] as $estado) {
                app(Acceso::class)->actualizar($admin, $this->usuario, [
                    'rol_id' => $this->usuario->rol_id, 'estado' => $estado,
                ]);
            }
        });

        $this->postJson('/api/v1/login', $this->credenciales())->assertUnauthorized();
        $this->assertFalse($pendiente);
        $this->assertTrue($this->usuario->fresh()->habilitado());
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('auditorias', ['accion' => 'LOGIN_FALLIDO', 'origen' => 'API']);
        $this->emitir();
    }

    public function test_fallo_de_auditoria_revierte_la_emision(): void
    {
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new \RuntimeException('Fallo simulado'));
        $this->postJson('/api/v1/login', $this->credenciales())->assertServerError();
        $this->assertNull($this->usuario->fresh()->ultimo_acceso_at);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_fallo_de_auditoria_revierte_clave_y_revocacion(): void
    {
        $token = $this->emitir();
        $nueva = Str::random(24);
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new \RuntimeException('Fallo simulado'));
        $this->withToken($token)->patchJson(self::CLAVE, [
            'current_password' => $this->clave, 'password' => $nueva, 'password_confirmation' => $nueva,
        ])->assertServerError();
        $this->assertSame($this->usuario->password, $this->usuario->fresh()->password);
        $this->assertSame($this->usuario->firmaAcceso(), $this->usuario->fresh()->firmaAcceso());
        Auth::forgetGuards();
        $this->getJson('/api/v1/me')->assertOk();
    }
}
