<?php

use App\Services\Acceso;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli' || getenv('BOVI_NEWMAN') !== '1') {
    exit(1);
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

$config = config('database.connections.mysql');
if ($app->configurationIsCached() || ! $app->environment('testing')
    || config('database.default') !== 'mysql' || $config['database'] !== 'bovicontrol_testing'
    || ! in_array($config['host'], ['127.0.0.1', 'localhost'], true) || $config['url'] || $config['unix_socket']
    || config('cache.default') !== 'array' || config('session.driver') !== 'array'
    || DB::selectOne('SELECT DATABASE() AS destino')->destino !== 'bovicontrol_testing') {
    exit(2);
}

// Solo el adaptador aislado habilita los escenarios de regresión anteriores y la fecha fija de demo.
config([
    'bovicontrol.facturacion.leche_directa' => getenv('BOVI_FACTURACION_HISTORICA') === '1',
    'bovicontrol.facturacion.fecha_semanal_pruebas' => getenv('BOVI_LECHE_SEMANAL') === '1' ? '2026-12-19 09:00:00' : null,
]);

function conteos(): array
{
    $tablas = ['users', 'personal_access_tokens', 'auditorias', 'razas', 'categorias_animales',
        'propositos_productivos', 'animales', 'lotes', 'historial_lotes', 'roles', 'unidades_medida',
        'categorias_insumos', 'insumos', 'movimientos_inventario', 'tipos_eventos_sanitarios',
        'bitacoras_alimentacion', 'detalles_alimentacion', 'bitacoras_sanidad', 'detalles_sanidad',
        'lotes_ganado', 'lote_ganado_animal', 'entregas_leche', 'detalles_entregas_leche',
        'entregas_semanales_leche', 'entrega_semanal_origenes',
        'clientes', 'productos', 'metodos_pago', 'series_facturacion', 'facturas', 'detalles_facturas', 'pagos_facturas',
        'migrations'];

    return collect($tablas)->mapWithKeys(fn ($tabla) => [$tabla => DB::table($tabla)->count()])->all();
}

function enviar(array $mensaje): void
{
    fwrite(STDOUT, json_encode($mensaje, JSON_THROW_ON_ERROR)."\n");
}

$antes = conteos();
if ($antes['users'] || $antes['roles'] !== 3 || $antes['unidades_medida'] !== 5) {
    exit(3);
}

$kernel = $app->make(Kernel::class);
DB::beginTransaction();
try {
    $username = 'prueba_'.Str::lower(Str::random(12));
    $password = getenv('BOVI_POSTMAN_CLAVE') ?: Str::random(32);
    $app->make(Acceso::class)->crear([
        'name' => 'Administración de prueba', 'email' => $username.'@example.test',
        'username' => $username, 'password' => $password,
    ], null);
    enviar(compact('username', 'password'));

    // Una sola conexión para toda la colección, con guardias independientes por solicitud.
    while (($linea = fgets(STDIN)) !== false) {
        $entrada = json_decode($linea, true, flags: JSON_THROW_ON_ERROR);
        if (DB::transactionLevel() !== 1 || ! DB::connection()->getPdo()->inTransaction()) {
            throw new RuntimeException('Transacción de pruebas interrumpida.');
        }
        Auth::forgetGuards();
        $request = Request::create($entrada['url'], $entrada['method'], server: [
            'HTTP_ACCEPT' => $entrada['accept'],
            'CONTENT_TYPE' => $entrada['type'],
            'HTTP_AUTHORIZATION' => $entrada['authorization'],
            'REMOTE_ADDR' => '127.0.0.1',
        ], content: $entrada['body']);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);
        enviar([
            'status' => $response->getStatusCode(),
            'headers' => $response->headers->all(),
            'body' => $response->getContent(),
        ]);
    }
} finally {
    DB::rollBack(0);
}

enviar(['revertido' => DB::selectOne('SELECT DATABASE() AS destino')->destino === 'bovicontrol_testing'
    && DB::transactionLevel() === 0 && conteos() === $antes]);
