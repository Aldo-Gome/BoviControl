<?php

use App\Http\Controllers\Api\V1\AnimalController;
use App\Http\Controllers\Api\V1\AutenticacionController;
use App\Http\Controllers\Api\V1\BitacoraController;
use App\Http\Controllers\Api\V1\BodegaController;
use App\Http\Controllers\Api\V1\CatalogoHatoController;
use App\Http\Controllers\Api\V1\FacturacionController;
use App\Http\Controllers\Api\V1\LecheSemanalController;
use App\Http\Controllers\Api\V1\LoteController;
use App\Http\Controllers\Api\V1\LoteGanadoController;
use App\Http\Controllers\Api\V1\ProduccionLecheController;
use App\Http\Controllers\Api\V1\UsuarioController;
use App\Models\Animal;
use App\Models\Bitacora;
use App\Models\EntregaLeche;
use App\Models\Factura;
use App\Models\Insumo;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/', fn () => response()->json(['data' => ['version' => 'v1']]))->name('version');
    Route::prefix('facturacion/leche/entregas-semanales')->name('facturacion.leche.')->middleware('api.privada')
        ->controller(LecheSemanalController::class)->can('operar', Factura::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{semanal}', 'show')->whereNumber('semanal')->name('show');
            Route::post('/{semanal}/facturas', 'facturar')->whereNumber('semanal')->name('facturar');
        });
    Route::prefix('lotes-ganado')->middleware('api.privada')->controller(LoteGanadoController::class)->can('operar', Lote::class)->group(function () {
        Route::get('/', 'index')->name('lotes-ganado.index');
        Route::get('/{grupo}', 'show')->whereNumber('grupo')->name('lotes-ganado.show');
        Route::get('/{grupo}/vacas', 'vacas')->whereNumber('grupo')->name('lotes-ganado.vacas');
        Route::post('/', 'store')->can('administrar', Lote::class)->name('lotes-ganado.store');
        Route::put('/{grupo}', 'update')->whereNumber('grupo')->can('administrar', Lote::class)->name('lotes-ganado.update');
    });
    Route::post('/login', [AutenticacionController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::prefix('facturacion')->name('facturacion.')->middleware('api.privada')->can('operar', Factura::class)->controller(FacturacionController::class)->group(function () {
        Route::get('/ganado/facturas', 'ganado')->name('ganado.index');
        Route::post('/ganado/facturas', 'store')->name('ganado.store');
        Route::get('/facturas', 'index')->name('facturas.index');
        Route::post('/facturas', 'store')->name('facturas.store');
        Route::get('/facturas/{factura}', 'show')->whereNumber('factura')->name('facturas.show');
        Route::put('/facturas/{factura}', 'update')->whereNumber('factura')->name('facturas.update');
        Route::post('/facturas/{factura}/emitir', 'emitir')->whereNumber('factura')->name('facturas.emitir');
        Route::post('/facturas/{factura}/anular', 'anular')->whereNumber('factura')->name('facturas.anular');
        Route::get('/facturas/{factura}/pagos', 'pagos')->whereNumber('factura')->name('pagos.index');
        Route::get('/facturas/{factura}/pagos/{pago}', 'pago')->whereNumber(['factura', 'pago'])->name('pagos.show');
        Route::post('/facturas/{factura}/pagos', 'cobrar')->whereNumber('factura')->name('pagos.store');
        Route::post('/facturas/{factura}/pagos/{pago}/reversos', 'revertirPago')
            ->whereNumber(['factura', 'pago'])->can('administrar', Factura::class)->name('pagos.revertir');
        Route::get('/clientes', 'clientes')->name('clientes.index');
        Route::post('/clientes', 'crearCliente')->name('clientes.store');
        Route::get('/clientes/{cliente}', 'cliente')->whereNumber('cliente')->name('clientes.show');
        Route::patch('/clientes/{cliente}', 'actualizarCliente')->whereNumber('cliente')->name('clientes.update');
        Route::get('/productos', 'productos')->name('productos.index');
        Route::get('/productos/{producto}', 'producto')->whereNumber('producto')->name('productos.show');
        Route::get('/metodos-pago', 'metodos')->name('metodos.index');
        Route::get('/metodos-pago/{metodo}', 'metodo')->whereNumber('metodo')->name('metodos.show');
        Route::get('/series', 'series')->name('series.index');
        Route::get('/series/{serie}', 'serie')->whereNumber('serie')->name('series.show');
        Route::can('administrar', Factura::class)->group(function () {
            Route::post('/productos', 'crearProducto')->name('productos.store');
            Route::patch('/productos/{producto}', 'actualizarProducto')->whereNumber('producto')->name('productos.update');
            Route::post('/metodos-pago', 'crearMetodo')->name('metodos.store');
            Route::patch('/metodos-pago/{metodo}', 'actualizarMetodo')->whereNumber('metodo')->name('metodos.update');
            Route::post('/series', 'crearSerie')->name('series.store');
            Route::patch('/series/{serie}', 'actualizarSerie')->whereNumber('serie')->name('series.update');
        });
    });

    Route::prefix('entregas-leche')->middleware('api.privada')->can('operar', EntregaLeche::class)->controller(ProduccionLecheController::class)->group(function () {
        Route::get('/', 'index')->name('leche.index');
        Route::get('/{entrega}', 'show')->whereNumber('entrega')->name('leche.show');
        Route::post('/', 'store')->name('leche.store');
        Route::put('/{entrega}', 'update')->whereNumber('entrega')->name('leche.update');
        Route::post('/{entrega}/confirmar', 'confirmar')->whereNumber('entrega')->name('leche.confirmar');
        Route::post('/{entrega}/anular', 'anular')->whereNumber('entrega')
            ->can('administrar', EntregaLeche::class)->name('leche.anular');
    });

    Route::middleware('api.privada')->can('operar', Bitacora::class)->controller(BitacoraController::class)->group(function () {
        Route::get('/bitacoras/{tipo}', 'index')->name('bitacoras.index');
        Route::get('/bitacoras/{tipo}/{id}', 'show')->whereNumber('id')->name('bitacoras.show');
        Route::post('/bitacoras/{tipo}', 'store')->name('bitacoras.store');
        Route::put('/bitacoras/{tipo}/{id}', 'update')->whereNumber('id')->name('bitacoras.update');
        Route::post('/bitacoras/{tipo}/{id}/confirmar', 'confirmar')->whereNumber('id')->name('bitacoras.confirmar');
        Route::post('/bitacoras/{tipo}/{id}/anular', 'anular')->whereNumber('id')
            ->can('administrar', Bitacora::class)->name('bitacoras.anular');
        Route::get('/eventos-sanitarios', 'eventos')->name('eventos-sanitarios.index');
        Route::get('/eventos-sanitarios/{evento}', 'evento')->whereNumber('evento')->name('eventos-sanitarios.show');
        Route::post('/eventos-sanitarios', 'crearEvento')->can('administrar', Bitacora::class)->name('eventos-sanitarios.store');
        Route::patch('/eventos-sanitarios/{evento}', 'actualizarEvento')->whereNumber('evento')
            ->can('administrar', Bitacora::class)->name('eventos-sanitarios.update');
    });

    Route::prefix('bodega')->middleware('api.privada')->can('consultar', Insumo::class)->controller(BodegaController::class)->group(function () {
        Route::get('/insumos', 'index')->name('insumos.index');
        Route::get('/insumos/{insumo}', 'show')->whereNumber('insumo')->withTrashed()->name('insumos.show');
        Route::get('/insumos/{insumo}/movimientos', 'libro')->whereNumber('insumo')->withTrashed()->name('insumos.libro');
        Route::get('/insumos/{insumo}/movimientos/{movimiento}', 'movimiento')->whereNumber(['insumo', 'movimiento'])
            ->withTrashed()->name('insumos.movimiento');
        Route::get('/categorias', 'categorias')->name('bodega.categorias');
        Route::get('/categorias/{categoria}', 'categoria')->whereNumber('categoria')->name('bodega.categoria');
        Route::get('/unidades', 'unidades')->name('bodega.unidades');
        Route::can('administrar', Insumo::class)->group(function () {
            Route::post('/insumos', 'store')->name('insumos.store');
            Route::patch('/insumos/{insumo}', 'update')->whereNumber('insumo')->name('insumos.update');
            Route::delete('/insumos/{insumo}', 'destroy')->whereNumber('insumo')->name('insumos.destroy');
            Route::post('/insumos/{insumo}/movimientos', 'registrar')->whereNumber('insumo')->name('insumos.registrar');
            Route::post('/insumos/{insumo}/movimientos/{movimiento}/reversos', 'revertir')
                ->whereNumber(['insumo', 'movimiento'])->name('insumos.revertir');
            Route::post('/categorias', 'crearCategoria')->name('bodega.crearCategoria');
            Route::patch('/categorias/{categoria}', 'editarCategoria')->whereNumber('categoria')->name('bodega.editarCategoria');
        });
    });

    Route::middleware('api.privada')->can('operar', Lote::class)->controller(LoteController::class)->group(function () {
        Route::get('/lotes', 'index')->name('lotes.index');
        Route::get('/lotes/{lote}', 'show')->whereNumber('lote')->name('lotes.show');
        Route::post('/lotes', 'store')->can('administrar', Lote::class)->name('lotes.store');
        Route::patch('/lotes/{lote}', 'update')->whereNumber('lote')->can('administrar', Lote::class)->name('lotes.update');
        Route::delete('/lotes/{lote}', 'destroy')->whereNumber('lote')->can('administrar', Lote::class)->name('lotes.destroy');
        Route::get('/animales/{animal}/ubicaciones', 'historial')->whereNumber('animal')->withTrashed()->name('ubicaciones.index');
        Route::post('/animales/{animal}/ubicaciones', 'mover')->whereNumber('animal')->name('ubicaciones.store');
        Route::get('/animales/{animal}/ubicaciones/{intervalo}', 'intervalo')->whereNumber(['animal', 'intervalo'])
            ->withTrashed()->name('ubicaciones.show');
    });

    Route::middleware(['api.privada', 'can:registrar,'.Animal::class])->group(function () {
        Route::controller(AnimalController::class)->prefix('animales')->name('animales.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{animal}', 'show')->whereNumber('animal')->name('show');
            Route::patch('/{animal}', 'update')->whereNumber('animal')->can('corregir', Animal::class)->name('update');
            Route::delete('/{animal}', 'destroy')->whereNumber('animal')->can('baja', Animal::class)->name('destroy');
        });

        Route::controller(CatalogoHatoController::class)->prefix('catalogos/{tipo}')->name('catalogos.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            Route::middleware('can:catalogos,'.Animal::class)->group(function () {
                Route::post('/', 'store')->name('store');
                Route::patch('/{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });
    });

    Route::middleware(['api.privada', 'can:sesionPropia,'.User::class])->group(function () {
        Route::get('/me', [AutenticacionController::class, 'me'])->name('me');
        Route::post('/logout', [AutenticacionController::class, 'logout'])->name('logout');
        Route::patch('/me/clave', [UsuarioController::class, 'cambiarClave'])->name('me.clave');
    });

    Route::middleware(['api.privada', 'can:administrar,'.User::class])->controller(UsuarioController::class)->group(function () {
        Route::get('/usuarios', 'index')->name('usuarios.index');
        Route::post('/usuarios', 'store')->name('usuarios.store');
        Route::get('/usuarios/{usuario}', 'show')->whereNumber('usuario')->name('usuarios.show');
        Route::patch('/usuarios/{usuario}', 'update')->whereNumber('usuario')->name('usuarios.update');
        Route::get('/roles', 'roles')->name('roles.index');
        Route::get('/roles/{rol:codigo}', 'rol')->name('roles.show');
    });
});
