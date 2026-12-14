<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/', fn () => response()->json(['data' => ['version' => 'v1']]))->name('version');
});
