<?php

namespace App\Http\Controllers;

use App\Enums\AlertLevel;
use App\Support\AlertMessage;
use App\Support\DeviceSelection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    public function index(Request $request): View
    {
        // Sama seperti Riwayat dan Dashboard (D18): ?device salah atau milik orang lain -> perangkat pertama.
        $selection = DeviceSelection::fromRequest($request);
        $device = $selection->device;

        return view('pages.notifications', [
            'devices' => $selection->devices,
            'device' => $device,
            'cooldownMinutes' => intdiv((int) config('nafas.alert_cooldown_seconds'), 60),
            // Pesan yang sama persis dengan yang dikirim ke Telegram; contoh selalu di atas ambang Bahaya perangkat.
            'previewMessage' => $device === null
                ? null
                : AlertMessage::for($device, AlertLevel::Bahaya, $device->danger_ppm + 10, now()),
        ]);
    }
}