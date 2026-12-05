<?php

namespace App\Http\Controllers;

use App\Support\DashboardStatus;
use App\Support\GaugeScale;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {

        $devices = $request->user()->devices()->orderBy('name')->get();


        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();
        $device?->loadMissing('latestReading');

        $reading = $device?->latestReading;
        $status = DashboardStatus::for($reading?->status_level);
        $gaugeFraction = $device ? GaugeScale::fraction($reading?->co_ppm, $device->danger_ppm) : 0.0;


        $events = $device?->events()->orderByDesc('occurred_at')->limit(5)->get() ?? collect();

        $telegramConnected = $device !== null && filled($device->telegram_chat_id);
        $cooldownMinutes = intdiv((int) config('nafas.alert_cooldown_seconds', 300), 60);
        
        return view('dashboard', compact(
            'devices',
            'device',
            'status',
            'reading',
            'gaugeFraction',
            'events',
            'telegramConnected',
            'cooldownMinutes',
        ));
    }
}