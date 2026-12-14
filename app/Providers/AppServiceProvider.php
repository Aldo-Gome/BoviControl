<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));
        RateLimiter::for('api-protegida', fn (Request $request) => Limit::perMinute(60)->by($request->user()->getAuthIdentifier()));
    }
}
