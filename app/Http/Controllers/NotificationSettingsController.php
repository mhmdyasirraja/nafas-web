<?php

namespace App\Http\Controllers;

use App\Enums\AlertLevel;
use App\Http\Requests\UpdateNotificationSettingsRequest;
use App\Models\Device;
use App\Support\AlertMessage;
use App\Support\DeviceSelection;
use Illuminate\Http\RedirectResponse;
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
            'lastNotification' => $device?->notifications()->latest('id')->first(),
        ]);
    }

    public function update(UpdateNotificationSettingsRequest $request, Device $device): RedirectResponse
    {
        // Otorisasi sudah dicek di request (DevicePolicy::update, 403 untuk perangkat orang lain).
        // forceFill aman: yang masuk hanya field hasil validated() dan config_version tidak tersentuh.
        $device->forceFill($request->validated())->save();

        return redirect()
            ->route('notifications', ['device' => $device->id])
            ->with('status', 'Pengaturan pemberitahuan disimpan.');
    }
}