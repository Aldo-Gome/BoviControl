param(
    [string]$Bin = 'C:\Program Files\MySQL\MySQL Server 9.6\bin'
)

$ErrorActionPreference = 'Stop'
if (!(Test-Path artisan) -or !(Test-Path (Join-Path $Bin 'mysqld.exe'))) {
    throw 'Ejecutar desde BoviControl e indicar el directorio bin de MySQL.'
}
$id = [Guid]::NewGuid().ToString('N').Substring(0,12)
$base = Join-Path (Resolve-Path storage/framework/testing) "v04-$id"
$null = New-Item -ItemType Directory -Path $base
$initLog = Join-Path $base 'init.log'
$serverLog = Join-Path $base 'server.log'
$listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback,0)
$listener.Start()
$port = $listener.LocalEndpoint.Port
$listener.Stop()
$mysql = Join-Path $bin 'mysql.exe'
$server = Join-Path $bin 'mysqld.exe'
& $server --no-defaults --initialize "--datadir=$base" "--log-error=$initLog"
if ($LASTEXITCODE) { throw 'No se inicializó la instancia temporal.' }
$match = Select-String -Path $initLog -Pattern 'temporary password is generated for root@localhost: (.+)$'
if (!$match) { throw 'No se pudo inicializar el acceso de la instancia temporal.' }
$env:MYSQL_PWD = $match.Matches[0].Groups[1].Value.Trim()
$new = 'A1!' + [Guid]::NewGuid().ToString('N')
$connection = @('--no-defaults','--protocol=TCP','--host=127.0.0.1',"--port=$port",'--user=root')
$p = Start-Process -FilePath $server -ArgumentList @('--no-defaults', "--datadir=""$base""", "--log-error=""$serverLog""", "--port=$port", '--bind-address=127.0.0.1','--mysqlx=OFF') -WindowStyle Hidden -PassThru
try {
    $ready = $false
    for($i=0;$i -lt 80;$i++) {
        if ((Test-Path -LiteralPath $serverLog) -and (Select-String -Path $serverLog -Pattern 'ready for connections' -Quiet)) {
            $ready = $true
            break
        }
        if ($p.HasExited) { throw 'La instancia temporal se detuvo.' }
        Start-Sleep -Milliseconds 250
    }
    if (!$ready) { throw 'La instancia temporal no abrió el puerto esperado.' }
    "ALTER USER 'root'@'localhost' IDENTIFIED BY '$new'; CREATE DATABASE bovicontrol_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;" | & $mysql @connection --connect-expired-password --batch
    if ($LASTEXITCODE) { throw 'No se preparó la base temporal.' }
    $env:MYSQL_PWD=$new
    $env:BOVI_V04_DIR=$base
    $env:APP_ENV='testing'
    $env:DB_CONNECTION='mysql'
    $env:DB_URL=''
    $env:DB_HOST='127.0.0.1'
    $env:DB_PORT="$port"
    $env:DB_SOCKET=''
    $env:DB_USERNAME='root'
    $env:DB_PASSWORD=$new
    $env:DB_DATABASE='bovicontrol_testing'
    $env:CACHE_STORE='array'
    $env:SESSION_DRIVER='array'
    $env:QUEUE_CONNECTION='sync'
    $env:LOG_CHANNEL='null'
    $env:BCRYPT_ROUNDS='4'
    @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if ($app->configurationIsCached()) exit(1);
$db = Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS db, @@datadir AS dir');
exit($db->db === 'bovicontrol_testing' && realpath($db->dir) === realpath(getenv('BOVI_V04_DIR')) ? 0 : 1);
'@ | php
    if ($LASTEXITCODE) { throw 'Destino incorrecto.' }
    php artisan migrate --force
    if ($LASTEXITCODE) { throw 'No se instalaron las migraciones en la instancia temporal.' }
    php artisan db:seed --force
    if ($LASTEXITCODE) { throw 'No se instalaron los catálogos en la instancia temporal.' }
    php tests/Concurrent/lotes.php
    if ($LASTEXITCODE) { throw 'V04 falló.' }
} finally {
    if (!$p.HasExited) {
        & (Join-Path $bin 'mysqladmin.exe') @connection shutdown
        if (!$p.WaitForExit(10000)) {
            Stop-Process -InputObject $p
            $p.WaitForExit()
        }
    }
    Write-Output "Instancia V04 detenida: v04-$id"
}
