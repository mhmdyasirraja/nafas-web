<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Jobs\SendAlertNotification;
use App\Models\AlertNotification;
use App\Models\Device;
use App\Support\AlertMessage;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class AlertDispatcher
{
    public function __construct(private readonly TelegramClient $telegram) {}

    /**
     * Mengevaluasi satu pembacaan. Mengembalikan notifikasi yang dicatat dan dijadwalkan kirim, atau null bila
     * tidak ada pesan yang perlu dikirim (Aman, toggle mati, Telegram belum siap, atau tertahan cooldown).
     */
    public function handle(Device $device, AlertLevel $level, float $ppm, CarbonInterface $at): ?AlertNotification
    {
        if (! $this->isEligible($device, $level)) {
            return null;
        }

        $notification = DB::transaction(function () use ($device, $level, $ppm, $at) {
            // Kunci baris perangkat: dua pembacaan yang datang bersamaan tidak boleh sama-sama lolos cooldown.
            Device::whereKey($device->getKey())->lockForUpdate()->first();

            if ($this->inCooldown($device, $level)) {
                return null;
            }

            return $device->notifications()->create([
                'level' => $level->value,
                'channel' => 'telegram',
                'message' => AlertMessage::for($device, $level, $ppm, $at),
                'status' => 'pending',
            ]);
        });

        if ($notification !== null) {
            $this->send($notification);
        }

        return $notification;
    }

    private function isEligible(Device $device, AlertLevel $level): bool
    {
        $enabled = match ($level) {
            AlertLevel::Waspada => (bool) $device->notify_on_warning,
            AlertLevel::Bahaya => (bool) $device->notify_on_danger,
            AlertLevel::Aman => false,
        };

        return $enabled && filled($device->telegram_chat_id) && $this->telegram->isConfigured();
    }

    /** Cooldown per level per perangkat (D4). Pesan Bahaya tidak tertahan cooldown Waspada, dan sebaliknya. */
    private function inCooldown(Device $device, AlertLevel $level): bool
    {
        $seconds = (int) config('nafas.alert_cooldown_seconds', 300);

        return AlertNotification::query()
            ->where('device_id', $device->getKey())
            ->where('level', $level->value)
            ->where('channel', 'telegram')
            // Yang gagal tidak menahan cooldown, jadi pembacaan berikutnya mencoba lagi.
            ->whereIn('status', ['pending', 'sent'])
            ->where('created_at', '>', now()->subSeconds($seconds))
            ->exists();
    }

    private function send(AlertNotification $notification): void
    {
        // Konsol (artisan, test): kirim langsung. HTTP: setelah respons dikirim, supaya alat tidak menunggu Telegram (T1).
        if (app()->runningInConsole()) {
            SendAlertNotification::dispatchSync($notification->id);
        } else {
            SendAlertNotification::dispatchAfterResponse($notification->id);
        }
    }
}