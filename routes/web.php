<?php

use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\BodegaController;
use App\Http\Controllers\FacturacionController;
use App\Http\Controllers\HatoController;
use App\Http\Controllers\LecheSemanalController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\LoteGanadoController;
use App\Http\Controllers\ProduccionLecheController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\AccesoVigente;
use App\Models\Animal;
use App\Models\Bitacora;
use App\Models\EntregaLeche;
use App\Models\Factura;
use App\Models\Insumo;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/', 'login')->name('login');
    Route::post('/login', [SesionController::class, 'entrar'])->middleware('throttle:6,1')->name('entrar');
});

Route::middleware(['auth', AccesoVigente::class])->group(function () {
    Route::prefix('facturacion/leche')->name('facturacion.leche.')->controller(LecheSemanalController::class)
        ->can('operar', Factura::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{semanal}', 'show')->whereNumber('semanal')->name('show');
            Route::post('/{semanal}/facturas', 'facturar')->whereNumber('semanal')->name('facturar');
        });
    Route::prefix('lotes-ganado')->controller(LoteGanadoController::class)->can('operar', Lote::class)->group(function () {
        Route::get('/', 'index')->name('lotes-ganado.index');
        Route::get('/nuevo', 'formulario')->can('administrar', Lote::class)->name('lotes-ganado.nuevo');
        Route::get('/{grupo}', 'show')->whereNumber('grupo')->name('lotes-ganado.show');
        Route::post('/', 'store')->can('administrar', Lote::class)->name('lotes-ganado.store');
        Route::put('/{grupo}', 'update')->whereNumber('grupo')->can('administrar', Lote::class)->name('lotes-ganado.update');
    });
    Route::prefix('facturacion')->controller(FacturacionController::class)->can('operar', Factura::class)->group(function () {
        Route::get('/ganado', 'ganado')->name('facturacion.ganado');
        Route::get('/', 'index')->name('facturacion.index');
        Route::get('/facturas/nueva', 'formulario')->name('facturacion.nueva');
        Route::get('/facturas/{factura}', 'show')->whereNumber('factura')->name('facturacion.show');
        Route::get('/facturas/{factura}/editar', 'formulario')->whereNumber('factura')->name('facturacion.editar');
        Route::post('/facturas', 'store')->name('facturacion.store');
        Route::put('/facturas/{factura}', 'update')->whereNumber('factura')->name('facturacion.update');
        Route::post('/facturas/{factura}/emitir', 'emitir')->whereNumber('factura')->name('facturacion.emitir');
        Route::post('/facturas/{factura}/anular', 'anular')->whereNumber('factura')->name('facturacion.anular');
        Route::post('/facturas/{factura}/pagos', 'cobrar')->whereNumber('factura')->name('facturacion.pagos.store');
        Route::post('/facturas/{factura}/pagos/{pago}/reversos', 'revertirPago')
            ->whereNumber(['factura', 'pago'])->can('administrar', Factura::class)->name('facturacion.pagos.revertir');
        Route::get('/clientes', 'clientes')->name('facturacion.clientes');
        Route::post('/clientes', 'crearCliente')->name('facturacion.clientes.store');
        Route::patch('/clientes/{cliente}', 'actualizarCliente')->whereNumber('cliente')->name('facturacion.clientes.update');
        Route::get('/catalogos', 'catalogos')->name('facturacion.catalogos');
        Route::can('administrar', Factura::class)->group(function () {
            Route::post('/productos', 'crearProducto')->name('facturacion.productos.store');
            Route::patch('/productos/{producto}', 'actualizarProducto')->whereNumber('producto')->name('facturacion.productos.update');
            Route::post('/metodos-pago', 'crearMetodo')->name('facturacion.metodos.store');
            Route::patch('/metodos-pago/{metodo}', 'actualizarMetodo')->whereNumber('metodo')->name('facturacion.metodos.update');
            Route::post('/series', 'crearSerie')->name('facturacion.series.store');
            Route::patch('/series/{serie}', 'actualizarSerie')->whereNumber('serie')->name('facturacion.series.update');
        });
    });

    Route::prefix('produccion-leche')->controller(ProduccionLecheController::class)->can('operar', EntregaLeche::class)->group(function () {
        Route::get('/', 'index')->name('leche.index');
        Route::get('/nueva', 'formulario')->name('leche.nueva');
        Route::get('/vacas-del-lote/{grupo}', 'vacas')->whereNumber('grupo')->name('leche.vacas');
        Route::get('/{entrega}', 'show')->whereNumber('entrega')->name('leche.show');
        Route::get('/{entrega}/editar', 'formulario')->whereNumber('entrega')->name('leche.editar');
        Route::post('/', 'store')->name('leche.store');
        Route::put('/{entrega}', 'update')->whereNumber('entrega')->name('leche.update');
        Route::post('/{entrega}/confirmar', 'confirmar')->whereNumber('entrega')->name('leche.confirmar');
        Route::post('/{entrega}/anular', 'anular')->whereNumber('entrega')
            ->can('administrar', EntregaLeche::class)->name('leche.anular');
    });

    Route::controller(BitacoraController::class)->can('operar', Bitacora::class)->group(function () {
        Route::get('/bitacoras/{tipo}', 'index')->name('bitacoras.index');
        Route::get('/bitacoras/{tipo}/nueva', 'formulario')->name('bitacoras.nueva');
        Route::get('/bitacoras/{tipo}/{id}', 'show')->whereNumber('id')->name('bitacoras.show');
        Route::get('/bitacoras/{tipo}/{id}/editar', 'formulario')->whereNumber('id')->name('bitacoras.editar');
        Route::post('/bitacoras/{tipo}', 'store')->name('bitacoras.store');
        Route::put('/bitacoras/{tipo}/{id}', 'update')->whereNumber('id')->name('bitacoras.update');
        Route::post('/bitacoras/{tipo}/{id}/confirmar', 'confirmar')->whereNumber('id')->name('bitacoras.confirmar');
        Route::post('/bitacoras/{tipo}/{id}/anular', 'anular')->whereNumber('id')
            ->can('administrar', Bitacora::class)->name('bitacoras.anular');
        Route::get('/eventos-sanitarios', 'eventos')->name('eventos-sanitarios.index');
        Route::post('/eventos-sanitarios', 'crearEvento')->can('administrar', Bitacora::class)->name('eventos-sanitarios.store');
        Route::patch('/eventos-sanitarios/{evento}', 'actualizarEvento')->whereNumber('evento')
            ->can('administrar', Bitacora::class)->name('eventos-sanitarios.update');
    });

    Route::prefix('bodega')->controller(BodegaController::class)->can('consultar', Insumo::class)->group(function () {
        Route::get('/', 'index')->name('insumos.index');
        Route::get('/catalogos', 'catalogos')->name('bodega.catalogos');
        Route::get('/insumos/{insumo}', 'show')->whereNumber('insumo')->withTrashed()->name('insumos.show');
        Route::can('administrar', Insumo::class)->group(function () {
            Route::get('/insumos/nuevo', 'formulario')->name('insumos.nuevo');
            Route::get('/insumos/{insumo}/editar', 'formulario')->whereNumber('insumo')->name('insumos.editar');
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

    Route::controller(LoteController::class)->can('operar', Lote::class)->group(function () {
        Route::get('/lotes', 'index')->name('lotes.index');
        Route::get('/lotes/{lote}', 'show')->whereNumber('lote')->name('lotes.show');
        Route::post('/lotes', 'store')->can('administrar', Lote::class)->name('lotes.store');
        Route::patch('/lotes/{lote}', 'update')->whereNumber('lote')->can('administrar', Lote::class)->name('lotes.update');
        Route::delete('/lotes/{lote}', 'destroy')->whereNumber('lote')->can('administrar', Lote::class)->name('lotes.destroy');
        Route::get('/hato/{animal}/ubicaciones', 'historial')->whereNumber('animal')->withTrashed()->name('ubicaciones.index');
        Route::post('/hato/{animal}/ubicaciones', 'mover')->whereNumber('animal')->name('ubicaciones.store');
    });

    Route::view('/inicio', 'inicio')->name('inicio');
    Route::post('/logout', [SesionController::class, 'salir'])->name('logout');
    Route::patch('/mi-cuenta/clave', [UsuarioController::class, 'cambiarClave'])->name('cuenta.clave');

    Route::prefix('hato')->controller(HatoController::class)->middleware('can:registrar,'.Animal::class)->group(function () {
        Route::get('/', 'index')->name('hato');
        Route::get('/nuevo', 'formulario')->name('hato.nuevo');
        Route::post('/', 'registrar')->name('hato.registrar');
        Route::get('/{animal}', 'show')->whereNumber('animal')->name('hato.show');
        Route::get('/{animal}/editar', 'editar')->whereNumber('animal')->can('corregir', Animal::class)->name('hato.editar');
        Route::patch('/{animal}', 'actualizar')->whereNumber('animal')->can('corregir', Animal::class)->name('hato.actualizar');
        Route::delete('/{animal}', 'baja')->whereNumber('animal')->can('baja', Animal::class)->name('hato.baja');

        Route::middleware('can:catalogos,'.Animal::class)->group(function () {
            Route::get('/catalogos', 'catalogos')->name('hato.catalogos');
            Route::post('/catalogos/{tipo}', 'crear')->name('hato.crear');
            Route::patch('/catalogos/{tipo}/{id}', 'actualizarCatalogo')->whereNumber('id')->name('hato.catalogos.actualizar');
        });
    });

    Route::middleware('can:administrar,'.User::class)->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{usuario}', [UsuarioController::class, 'show'])->whereNumber('usuario')->name('usuarios.show');
        Route::patch('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    });
});
