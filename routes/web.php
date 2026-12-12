<?php

use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\AccesoVigente;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/', 'login')->name('login');
    Route::post('/login', [SesionController::class, 'entrar'])->middleware('throttle:6,1')->name('entrar');
});

Route::middleware(['auth', AccesoVigente::class])->group(function () {
    Route::view('/inicio', 'inicio')->name('inicio');
    Route::post('/logout', [SesionController::class, 'salir'])->name('logout');

    Route::middleware('can:administrar,'.User::class)->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::patch('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    });
});
