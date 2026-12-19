<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Lapis 1, sebelum autentikasi: membatasi tebak-tebakan token dan banjir permintaan dari satu alamat.
        RateLimiter::for('device-ip', fn(Request $request) => Limit::perMinute(60)->by('ip:' . $request->ip()));
        RateLimiter::for('device-readings', fn(Request $request) => Limit::perMinute(20)
            ->by('token:' . hash('sha256', (string) $request->bearerToken())));
    }
}
