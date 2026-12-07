<?php

namespace App\Http\Controllers;

use App\Support\DeviceSelection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    public function index(Request $request): View
    {
        // Sama seperti Riwayat dan Dashboard (D18): ?device salah atau milik orang lain -> perangkat pertama.
        $selection = DeviceSelection::fromRequest($request);

        return view('pages.notifications', [
            'devices' => $selection->devices,
            'device' => $selection->device,
            'cooldownMinutes' => intdiv((int) config('nafas.alert_cooldown_seconds'), 60),
        ]);
    }
}