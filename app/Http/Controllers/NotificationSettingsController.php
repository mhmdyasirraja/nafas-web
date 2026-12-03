<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    public function index(Request $request): View
    {
        
        $devices = $request->user()->devices()->orderBy('name')->get();

        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();

        return view('pages.notifications', [
            'devices' => $devices,
            'device' => $device,
            'cooldownMinutes' => intdiv((int) config('nafas.alert_cooldown_seconds'), 60),
        ]);
    }
}