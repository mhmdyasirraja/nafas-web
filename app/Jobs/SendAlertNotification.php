<?php

namespace App\Jobs;

use App\Enums\EventType;
use App\Models\AlertNotification;
use App\Services\TelegramClient;
use App\Services\TelegramException;
use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

/** Mengirim satu notifikasi yang sudah dicatat (pending) dan mencatat hasilnya. Aman dijalankan dua kali. */
class SendAlertNotification
{
    use Dispatchable;

    public function __construct(public int $notificationId) {}

    public function handle(TelegramClient $telegram): void
    {
        $notification = AlertNotification::with('device')->find($this->notificationId);

        // Sudah dikirim, sudah gagal, atau sudah dihapus: tidak ada yang dikerjakan (tidak ada pesan ganda).
        if ($notification === null || $notification->status !== 'pending') {
            return;
        }

        $chatId = $notification->device->telegram_chat_id;

        if (blank($chatId)) {
            $this->fail($notification, 'Perangkat tidak punya Telegram chat ID.');

            return;
        }

        try {
            $telegram->sendMessage((string) $chatId, $notification->message);
        } catch (TelegramException $e) {
            $this->fail($notification, $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->fail($notification, 'Kesalahan tak terduga saat mengirim ke Telegram.');

            return;
        }

        $notification->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        $this->record($notification, EventType::TelegramSent, 'Telegram terkirim');
    }

    private function fail(AlertNotification $notification, string $reason): void
    {
        $notification->update(['status' => 'failed', 'error' => $reason]);
        $this->record($notification, EventType::TelegramFailed, 'Telegram gagal terkirim');
    }

    /** Tampil di "Aktivitas terbaru" supaya hasil kirim terlihat di dashboard. Alasan gagal hanya di alert_notifications. */
    private function record(AlertNotification $notification, EventType $type, string $text): void
    {
        $notification->device->events()->create([
            'type' => $type,
            'level' => $notification->level,
            'message' => $text.' · '.ucfirst($notification->level->value),
            'occurred_at' => now(),
        ]);
    }
}