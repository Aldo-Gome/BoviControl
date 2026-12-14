<?php

use App\Http\Controllers\Api\V1\AutenticacionController;
use App\Http\Controllers\Api\V1\UsuarioController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/', fn () => response()->json(['data' => ['version' => 'v1']]))->name('version');
    Route::post('/login', [AutenticacionController::class, 'login'])->middleware('throttle:api-login')->name('login');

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
