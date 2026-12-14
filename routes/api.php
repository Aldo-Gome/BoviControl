<?php

use App\Http\Controllers\Api\V1\AutenticacionController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/', fn () => response()->json(['data' => ['version' => 'v1']]))->name('version');
    Route::post('/login', [AutenticacionController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::middleware(['api.privada', 'can:sesionPropia,'.User::class])->group(function () {
        Route::get('/me', [AutenticacionController::class, 'me'])->name('me');
        Route::post('/logout', [AutenticacionController::class, 'logout'])->name('logout');
    });
});
