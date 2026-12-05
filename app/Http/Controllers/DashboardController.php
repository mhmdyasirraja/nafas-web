<?php

namespace App\Http\Controllers;

use App\Enums\HistoryRange;
use App\Support\DashboardStatus;
use App\Support\GaugeScale;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        // Mulai dari relasi user: perangkat orang lain tidak pernah ikut terambil (anti-IDOR).
        $devices = $request->user()->devices()->orderBy('name')->get();

        // ?device salah atau milik orang lain jatuh diam-diam ke perangkat pertama (D18).
        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();
        $device?->loadMissing('latestReading');

        $reading = $device?->latestReading;
        $status = DashboardStatus::for($reading?->status_level);
        $gaugeFraction = $device ? GaugeScale::fraction($reading?->co_ppm, $device->danger_ppm) : 0.0;

        // Mockup: tab "1 jam" aktif secara default. ?range salah jatuh ke default.
        $range = HistoryRange::tryFrom((string) $request->query('range')) ?? HistoryRange::OneHour;

        // Index (device_id, occurred_at) sudah ada; 5 terbaru cukup untuk ringkasan.
        $events = $device?->events()->orderByDesc('occurred_at')->limit(5)->get() ?? collect();

        $telegramConnected = $device !== null && filled($device->telegram_chat_id);
        $cooldownMinutes = intdiv((int) config('nafas.alert_cooldown_seconds', 300), 60);

        return view('dashboard', compact(
            'devices', 'device', 'status', 'reading', 'gaugeFraction',
            'range', 'events', 'telegramConnected', 'cooldownMinutes',
        ));
    }
}