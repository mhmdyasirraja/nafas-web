<?php

namespace App\Jobs;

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
    }

    private function fail(AlertNotification $notification, string $reason): void
    {
        $notification->update(['status' => 'failed', 'error' => $reason]);
    }
}