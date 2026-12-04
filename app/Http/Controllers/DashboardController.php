<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        // Mulai dari relasi user: perangkat orang lain tidak pernah ikut terambil (anti-IDOR).
        $devices = $request->user()->devices()->orderBy('name')->get();

        // Sama seperti Riwayat/Pemberitahuan (D18): ?device salah atau milik orang lain
        // jatuh diam-diam ke perangkat pertama.
        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();

        $device?->loadMissing('latestReading');

        return view('dashboard', compact('devices', 'device'));
    }
}