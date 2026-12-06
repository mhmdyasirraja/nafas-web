<?php

namespace App\Http\Controllers;

use App\Enums\HistoryRange;
use App\Models\Device;
use App\Support\DashboardStatus;
use App\Support\GaugeScale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $devices = $request->user()->devices()->orderBy('name')->get();


        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();


        $range = HistoryRange::tryFrom((string) $request->query('range')) ?? HistoryRange::OneHour;

        return view('dashboard', [
            'devices' => $devices,
            'device' => $device,
            'range' => $range,
        ] + $this->liveData($device));
    }

    /**
     * Data untuk bagian dashboard yang diperbarui otomatis (banner, gauge, status perangkat, aktivitas).
     * Dipakai halaman dan endpoint polling supaya keduanya tidak bisa berbeda.
     *
     * @return array<string, mixed>
     */

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate(['device' => ['required', 'integer']]);

        // Beda dari halaman (D18): polling tidak boleh diam-diam berpindah ke perangkat lain, jadi 404.
        $device = $request->user()->devices()->find($validated['device']);
        abort_if($device === null, 404);

        $data = $this->liveData($device);

        return response()->json([
            'level' => $data['status']->level?->value,
            'ppm' => $data['reading']?->co_ppm,
            'online' => $device->isOnline(),
            'html' => view('dashboard.live', ['device' => $device] + $data)->render(),
        ]);
    }
    private function liveData(?Device $device): array
    {
        $device?->loadMissing('latestReading');
        $reading = $device?->latestReading;

        return [
            'reading' => $reading,
            'status' => DashboardStatus::for($reading?->status_level),
            'gaugeFraction' => $device ? GaugeScale::fraction($reading?->co_ppm, $device->danger_ppm) : 0.0,

            'events' => $device?->events()->orderByDesc('occurred_at')->limit(5)->get() ?? collect(),
            'telegramConnected' => $device !== null && filled($device->telegram_chat_id),
            'cooldownMinutes' => intdiv((int) config('nafas.alert_cooldown_seconds', 300), 60),
            'pollSeconds' => max(2, (int) config('nafas.dashboard_poll_seconds', 5)),
        ];
    }
}