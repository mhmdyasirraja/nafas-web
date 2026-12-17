<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = $this->resolve($request->bearerToken());

        if ($device === null) {
            // Pesan sama untuk token tidak ada, salah, atau tidak dikenal: tidak membocorkan mana yang benar.
            return response()->json(['message' => 'Unauthenticated.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }

    private function resolve(?string $token): ?Device
    {
        if (blank($token)) {
            return null;
        }

        $hash = hash('sha256', $token);
        $device = Device::where('token_hash', $hash)->first();

        // Pembanding waktu-konstan sebagai lapis kedua setelah pencarian lewat indeks unik.
        return ($device !== null && hash_equals($device->token_hash, $hash)) ? $device : null;
    }
}