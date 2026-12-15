<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TelegramClient
{
    public function isConfigured(): bool
    {
        return filled($this->token());
    }

    /** Kirim teks biasa (tanpa parse_mode, supaya karakter khusus tidak merusak pesan). */
    public function sendMessage(string $chatId, string $text): void
    {
        $this->call('sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
            'disable_web_page_preview' => true,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getUpdates(): array
    {
        return $this->call('getUpdates', ['timeout' => 0, 'limit' => 100]) ?? [];
    }

    private function call(string $method, array $payload): mixed
    {
        $token = $this->token();

        if (blank($token)) {
            throw new TelegramException('Token bot Telegram belum diisi (TELEGRAM_BOT_TOKEN di .env).');
        }

        try {
            // Target notifikasi <= 10 detik: timeout pendek, tanpa retry (pembacaan berikutnya mencoba lagi).
            $response = Http::asJson()->acceptJson()->connectTimeout(3)->timeout(5)
                ->post("https://api.telegram.org/bot{$token}/{$method}", $payload);
        } catch (ConnectionException $e) {
            // Pesan Guzzle memuat URL lengkap termasuk token, jadi dibersihkan dan exception asal tidak diteruskan.
            throw new TelegramException(
                'Tidak bisa terhubung ke Telegram: '.str_replace($token, '[token]', $e->getMessage())
            );
        }

        $body = $response->json();

        if ($response->failed() || ! ($body['ok'] ?? false)) {
            $description = is_array($body) ? ($body['description'] ?? null) : null;

            throw new TelegramException(
                'Telegram menolak permintaan'.($description ? ": {$description}" : " (HTTP {$response->status()})")
            );
        }

        return $body['result'] ?? null;
    }

    private function token(): ?string
    {
        return config('services.telegram.bot_token');
    }
}