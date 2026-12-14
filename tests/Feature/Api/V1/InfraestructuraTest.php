<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class InfraestructuraTest extends TestCase
{
    private const PRIVADA = '/api/v1/prueba';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('bovicontrol_testing', DB::selectOne('SELECT DATABASE() AS destino')->destino);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());

        // Rutas efímeras para probar la infraestructura antes de publicar los casos de negocio.
        Route::middleware(['api', 'api.privada'])->get(self::PRIVADA, fn () => response()->noContent());
        Route::middleware(['api', 'throttle:api-login'])->post('/api/v1/limite', fn () => response()->noContent());
    }

    private function usuario(): User
    {
        return User::factory()->create(['password' => Str::random(24)]);
    }

    public function test_version_y_errores_sin_cabecera_accept(): void
    {
        $this->assertSame('/api/v1', route('api.v1.version', [], false));
        $this->get('/api/v1')->assertOk()->assertExactJson(['data' => ['version' => 'v1']])->assertCookieMissing(config('session.cookie'));
        $this->get('/api/v1/desconocida')->assertNotFound()->assertExactJson(['message' => 'Recurso no encontrado.']);
        $this->post('/api/v1')->assertStatus(405)->assertHeader('Allow')->assertJsonStructure(['message']);
        $this->get('/')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_autenticacion_api_exige_bearer_aun_con_sesion_web(): void
    {
        $this->get(self::PRIVADA)->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer')->assertExactJson(['message' => 'Autenticación requerida.']);
        $this->actingAs($this->usuario(), 'web')->get(self::PRIVADA)->assertUnauthorized();
        $this->withToken('invalido')->get(self::PRIVADA)->assertUnauthorized();
    }

    public function test_contrato_de_errores_no_expone_detalles_internos(): void
    {
        config(['app.debug' => true]);
        Route::middleware('api')->post('/api/v1/validar', fn () => request()->validate(['nombre' => 'required']));
        $this->post('/api/v1/validar')->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['nombre']]);

        foreach ([403, 409, 500] as $status) {
            $uri = '/api/v1/error/'.$status;
            Route::middleware('api')->get($uri, fn () => abort($status, 'Detalle interno'));
            $this->get($uri)->assertStatus($status)->assertJsonStructure(['message'])
                ->assertDontSee('Detalle interno')->assertJsonMissingPath('trace');
        }
    }

    public function test_solo_persiste_el_hash_y_vence_a_las_dos_horas(): void
    {
        $this->freezeSecond();
        $token = $this->usuario()->createToken('prueba');
        $this->assertSame(hash('sha256', explode('|', $token->plainTextToken, 2)[1]), $token->accessToken->fresh()->token);
        $this->withToken($token->plainTextToken);
        $this->travel(7199)->seconds();
        $this->get(self::PRIVADA)->assertNoContent();
        Auth::forgetGuards();
        $this->travel(1)->second();
        $this->get(self::PRIVADA)->assertUnauthorized();
    }

    public function test_rechaza_usuario_o_rol_inactivo(): void
    {
        $user = $this->usuario();
        $this->withToken($user->createToken('prueba')->plainTextToken);
        $user->estado = false;
        $user->save();
        $this->get(self::PRIVADA)->assertUnauthorized();
        Auth::forgetGuards();
        $user->estado = true;
        $user->save();
        $user->rol()->update(['estado' => 0]);
        $this->get(self::PRIVADA)->assertUnauthorized();
    }

    public function test_limite_de_login_por_ip_y_recuperacion(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/api/v1/limite')->assertNoContent();
        }
        $this->post('/api/v1/limite')->assertTooManyRequests()->assertHeader('Retry-After')->assertJsonStructure(['message']);
        $this->travel(61)->seconds();
        $this->post('/api/v1/limite')->assertNoContent();
    }

    public function test_limite_protegido_compartido_entre_tokens_del_mismo_usuario(): void
    {
        $user = $this->usuario();
        $this->withToken($user->createToken('uno')->plainTextToken);
        for ($i = 0; $i < 60; $i++) {
            $this->get(self::PRIVADA)->assertNoContent();
        }
        Auth::forgetGuards();
        $this->withToken($user->createToken('dos')->plainTextToken)->get(self::PRIVADA)->assertTooManyRequests();
        Auth::forgetGuards();
        $this->withToken($this->usuario()->createToken('otro')->plainTextToken)->get(self::PRIVADA)->assertNoContent();
    }
}
