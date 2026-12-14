<?php

use App\Models\Animal;
use App\Models\Rol;
use App\Models\User;
use App\Services\Lotes;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$directorio = realpath(getenv('BOVI_V04_DIR') ?: '') ?: '';
$raiz = realpath(__DIR__.'/../../storage/framework/testing').DIRECTORY_SEPARATOR;
$config = config('database.connections.mysql');

if ($app->configurationIsCached() || ! $app->environment('testing')
    || config('database.default') !== 'mysql' || $config['host'] !== '127.0.0.1'
    || (int) $config['port'] <= 1024 || (int) $config['port'] === 3306
    || $config['database'] !== 'bovicontrol_testing' || $config['url'] || $config['unix_socket']
    || ! str_starts_with($directorio, $raiz.'v04-')
    || realpath(DB::selectOne('SELECT @@datadir AS dir')->dir) !== $directorio
    || DB::selectOne('SELECT DATABASE() AS db')->db !== 'bovicontrol_testing') {
    throw new RuntimeException('V04 requiere una instancia temporal verificada.');
}

if (($argv[1] ?? null) === 'competir') {
    $actor = User::findOrFail((int) $argv[2]);
    $animal = Animal::findOrFail((int) $argv[3]);
    $lote = (int) $argv[4];
    echo DB::selectOne('SELECT CONNECTION_ID() AS id')->id."\n";
    flush();

    try {
        $app->make(Lotes::class)->mover($actor, $animal, $lote, null, null);
        echo "201\n";
    } catch (ValidationException $error) {
        echo $error->status."\n";
    }

    exit;
}

if (DB::table('users')->exists() || DB::table('lotes')->exists() || DB::table('animales')->exists()) {
    throw new RuntimeException('V04 requiere datos iniciales vacíos.');
}

function competir(int $actor, array $animales, array $lotes, string $tabla, int $bloqueo): void
{
    $procesos = [];
    try {
        DB::beginTransaction();
        DB::table($tabla)->where('id', $bloqueo)->lockForUpdate()->firstOrFail();
        foreach ($animales as $i => $animal) {
            $proceso = proc_open(
                [PHP_BINARY, __FILE__, 'competir', (string) $actor, (string) $animal, (string) $lotes[$i]],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => STDERR],
                $tuberias,
            );
            if (! is_resource($proceso)) {
                throw new RuntimeException('No se inició el competidor.');
            }
            fclose($tuberias[0]);
            $procesos[] = [$proceso, $tuberias[1]];
        }

        $conexiones = array_map(fn ($entrada) => (int) fgets($entrada[1]), $procesos);
        if (! min($conexiones) || count(array_unique($conexiones)) !== 2) {
            throw new RuntimeException('No se confirmaron dos conexiones independientes.');
        }

        $limite = microtime(true) + 5;
        do {
            $esperas = DB::table('performance_schema.data_lock_waits as e')
                ->join('performance_schema.threads as t', 't.THREAD_ID', '=', 'e.REQUESTING_THREAD_ID')
                ->whereIn('t.PROCESSLIST_ID', $conexiones)->distinct()->count('t.PROCESSLIST_ID');
            if ($esperas === 2) {
                break;
            }
            usleep(20000);
        } while (microtime(true) < $limite);

        if ($esperas !== 2) {
            throw new RuntimeException('No se observaron las dos conexiones esperando los bloqueos.');
        }
        DB::rollBack();

        $resultados = array_map(fn ($entrada) => (int) fgets($entrada[1]), $procesos);
        sort($resultados);
        if ($resultados !== [201, 409]) {
            throw new RuntimeException('Se esperaba un ingreso y un conflicto: '.implode(', ', $resultados));
        }
    } finally {
        if (DB::transactionLevel()) {
            DB::rollBack();
        }
        foreach ($procesos as [$proceso, $salida]) {
            fclose($salida);
            $codigo = proc_close($proceso);
            if ($codigo !== 0) {
                throw new RuntimeException('Un competidor terminó con error.');
            }
        }
    }
}

$actor = User::factory()->create(['rol_id' => Rol::where('codigo', 'operador')->sole()->id]);
$datos = [
    'sexo' => 'H',
    'raza_id' => DB::table('razas')->insertGetId(['nombre' => 'V04']),
    'categoria_animal_id' => DB::table('categorias_animales')->insertGetId(['nombre' => 'V04']),
    'proposito_productivo_id' => DB::table('propositos_productivos')->insertGetId(['nombre' => 'V04']),
];
$animales = [];
$lotes = [];
foreach (range(1, 3) as $n) {
    $animales[] = DB::table('animales')->insertGetId(['arete' => "V04-$n"] + $datos);
    $lotes[] = DB::table('lotes')->insertGetId(['nombre' => "V04-$n", 'tipo' => 'POTRERO', 'capacidad' => 1]);
}

competir($actor->id, [$animales[0], $animales[1]], [$lotes[0], $lotes[0]], 'lotes', $lotes[0]);
if (DB::table('historial_lotes')->where('lote_id', $lotes[0])->count() !== 1) {
    throw new RuntimeException('Se excedió el último cupo.');
}
echo "V04 último cupo: 201 y 409, un intervalo.\n";

competir($actor->id, [$animales[2], $animales[2]], [$lotes[1], $lotes[2]], 'animales', $animales[2]);
if (DB::table('historial_lotes')->where('animal_abierto_id', $animales[2])->count() !== 1) {
    throw new RuntimeException('Intervalo abierto duplicado.');
}
if (DB::table('auditorias')->where('accion', 'INGRESAR')->count() !== 2) {
    throw new RuntimeException('Auditoría de ingreso inconsistente.');
}
echo "V04 mismo animal: 201 y 409, un intervalo abierto.\n";
