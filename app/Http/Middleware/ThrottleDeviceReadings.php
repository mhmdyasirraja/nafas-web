<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleDeviceReadings
{
    private const MAX_PER_MINUTE = 20;

    public function handle(Request $request, Closure $next): Response
    {
        // Harus jalan sesudah AuthenticateDevice: kunci diambil dari perangkat yang sudah terautentikasi.
        $key = 'device-readings:'.$request->attributes->get('device')->getKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_MINUTE)) {
            return response()->json(['message' => 'Too Many Requests.'], 429, [
                'Retry-After' => RateLimiter::availableIn($key),
            ]);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}