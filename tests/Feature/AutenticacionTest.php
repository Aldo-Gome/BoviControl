<?php

namespace Tests\Feature;

use App\Http\Requests\CambiarClaveRequest;
use App\Http\Requests\LoginRequest;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso;
use App\Services\Auditoria;
use App\Services\Autenticacion;
use Illuminate\Http\Request;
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

    private const URL = '/api/v1/prueba-acceso';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        $this->clave = Str::random(24);
        $this->usuario = User::factory()->create(['password' => $this->clave]);

        Route::middleware('api')->post(self::URL, function (LoginRequest $request, Autenticacion $auth) {
            return ['token' => $auth->emitirToken($request->validated())->plainTextToken];
        });
        Route::middleware(['api', 'api.privada'])->group(function () {
            Route::get(self::URL, fn () => response()->noContent());
            Route::delete(self::URL, function (Request $request, Autenticacion $auth) {
                $auth->cerrarToken($request->user());

                return response()->noContent();
            });
            Route::patch(self::URL, function (CambiarClaveRequest $request, Acceso $acceso) {
                $acceso->cambiarClave($request->user(), $request->validated());

                return response()->noContent();
            });
        });
    }

    private function credenciales(): array
    {
        return ['username' => $this->usuario->username, 'password' => $this->clave];
    }

    private function emitir(): string
    {
        return $this->postJson(self::URL, $this->credenciales())->assertOk()->json('token');
    }

    public function test_auditoria_usa_el_grupo_de_ruta_y_datos_del_servidor(): void
    {
        $falso = ['origen' => 'SISTEMA', 'user_id' => 999, 'accion' => 'OTRA', 'operacion_id' => (string) Str::uuid()];
        $this->withHeaders(['X-Origen' => 'SISTEMA', 'X-Operacion-Id' => $falso['operacion_id']]);
        $this->post('/login', $this->credenciales() + $falso)->assertRedirect('/inicio');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $token = $this->postJson(self::URL, $this->credenciales() + $falso)->assertOk()->json('token');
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
        $this->withToken($uno)->deleteJson(self::URL)->assertNoContent();
        $this->assertDatabaseHas('auditorias', ['accion' => 'LOGOUT', 'origen' => 'API', 'user_id' => $this->usuario->id]);
        Auth::forgetGuards();
        $this->withToken($uno)->getJson(self::URL)->assertUnauthorized();
        $this->travel(7199)->seconds();
        $this->withToken($dos)->getJson(self::URL)->assertNoContent();
        Auth::forgetGuards();
        $this->travel(1)->second();
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_ingresos_denegados_son_genericos_y_auditados(): void
    {
        $this->postJson(self::URL, ['password' => Str::random(24)] + $this->credenciales())->assertUnauthorized();
        $this->usuario->estado = false;
        $this->usuario->save();
        $this->postJson(self::URL, $this->credenciales())->assertUnauthorized();
        $this->usuario->estado = true;
        $this->usuario->save();
        $this->usuario->rol()->update(['estado' => 0]);
        $this->postJson(self::URL, $this->credenciales())->assertUnauthorized();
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
            $this->withToken($tokens[0])->patchJson(self::URL, [
                'current_password' => $this->clave, 'password' => $nueva, 'password_confirmation' => $nueva,
            ])->assertNoContent();
            $this->assertTrue(Hash::check($nueva, $this->usuario->fresh()->password));
            $this->assertDatabaseHas('auditorias', ['accion' => 'CAMBIO_CLAVE', 'origen' => 'API', 'valores_nuevos' => null, 'valores_anteriores' => null]);
            $this->postJson(self::URL, $this->credenciales())->assertUnauthorized();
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
            $this->withToken($token)->getJson(self::URL)->assertUnauthorized();
        }
        Auth::forgetGuards();
        $this->withToken($ajeno)->getJson(self::URL)->assertNoContent();
    }

    public function test_clave_actual_incorrecta_no_revoca_ni_modifica(): void
    {
        $nueva = Str::random(24);
        $this->withToken($this->emitir())->patchJson(self::URL, [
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

        $this->postJson(self::URL, $this->credenciales())->assertUnauthorized();
        $this->assertFalse($pendiente);
        $this->assertTrue($this->usuario->fresh()->habilitado());
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('auditorias', ['accion' => 'LOGIN_FALLIDO', 'origen' => 'API']);
        $this->emitir();
    }

    public function test_fallo_de_auditoria_revierte_la_emision(): void
    {
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new \RuntimeException('Fallo simulado'));
        $this->postJson(self::URL, $this->credenciales())->assertServerError();
        $this->assertNull($this->usuario->fresh()->ultimo_acceso_at);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_fallo_de_auditoria_revierte_clave_y_revocacion(): void
    {
        $token = $this->emitir();
        $nueva = Str::random(24);
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new \RuntimeException('Fallo simulado'));
        $this->withToken($token)->patchJson(self::URL, [
            'current_password' => $this->clave, 'password' => $nueva, 'password_confirmation' => $nueva,
        ])->assertServerError();
        $this->assertSame($this->usuario->password, $this->usuario->fresh()->password);
        $this->assertSame($this->usuario->firmaAcceso(), $this->usuario->fresh()->firmaAcceso());
        Auth::forgetGuards();
        $this->getJson(self::URL)->assertNoContent();
    }
}
