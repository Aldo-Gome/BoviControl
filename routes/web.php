<?php

use App\Http\Controllers\HatoController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\AccesoVigente;
use App\Models\Animal;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/', 'login')->name('login');
    Route::post('/login', [SesionController::class, 'entrar'])->middleware('throttle:6,1')->name('entrar');
});

Route::middleware(['auth', AccesoVigente::class])->group(function () {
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
