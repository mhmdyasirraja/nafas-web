<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TelegramClient
{
    /**
     * Kirim pesan teks polos. Melempar TelegramException bila gagal.
     * Teks polos (tanpa parse_mode) supaya lokasi/nama buatan pengguna tidak perlu di-escape.
     */
    public function sendMessage(string $chatId, string $text): void
    {
        $token = config('services.telegram.token');

        if (blank($token)) {
            throw new TelegramException('TELEGRAM_BOT_TOKEN belum diatur di .env.');
        }

        try {
            $response = Http::timeout(5)
                ->connectTimeout(3)
                ->asJson()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'disable_web_page_preview' => true,
                ]);
        } catch (ConnectionException) {
            // Sengaja tidak merantai exception asli: pesannya memuat URL yang berisi token.
            throw new TelegramException('Tidak bisa terhubung ke Telegram (timeout atau jaringan).');
        }

        if ($response->failed()) {
            throw new TelegramException($response->json('description') ?? 'Telegram membalas HTTP '.$response->status());
        }
    }
}