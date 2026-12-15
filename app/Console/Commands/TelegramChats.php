<?php

namespace App\Console\Commands;

use App\Services\TelegramClient;
use App\Services\TelegramException;
use Illuminate\Console\Command;

class TelegramChats extends Command
{
    protected $signature = 'nafas:telegram-chats';

    protected $description = 'Daftar chat yang pernah menghubungi bot Telegram (untuk mencari chat ID)';

    public function handle(TelegramClient $telegram): int
    {
        try {
            $updates = $telegram->getUpdates();
        } catch (TelegramException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $chats = collect($updates)
            ->map(fn (array $update) => $update['message']['chat']
                ?? $update['my_chat_member']['chat']
                ?? $update['channel_post']['chat']
                ?? $update['edited_message']['chat']
                ?? null)
            ->filter()
            ->unique('id');

        if ($chats->isEmpty()) {
            $this->warn('Belum ada chat. Buka bot di Telegram lalu tekan Start (atau tambahkan bot ke grup dan kirim pesan), lalu jalankan lagi.');

            return self::SUCCESS;
        }

        $this->info('Chat yang ditemukan (salin angka di kolom pertama ke "Telegram chat ID" di halaman Perangkat):');

        foreach ($chats as $chat) {
            $name = $chat['title'] ?? trim(($chat['first_name'] ?? '').' '.($chat['last_name'] ?? ''));
            $handle = isset($chat['username']) ? ' (@'.$chat['username'].')' : '';

            $this->line("{$chat['id']}   {$chat['type']}   {$name}{$handle}");
        }

        return self::SUCCESS;
    }
}