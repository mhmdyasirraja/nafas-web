<?php

namespace App\Console\Commands;

use App\Services\TelegramClient;
use App\Services\TelegramException;
use Illuminate\Console\Command;

class TelegramTest extends Command
{
    protected $signature = 'telegram:test {chat_id}';

    protected $description = 'Kirim pesan uji ke Telegram (cek token bot dan chat ID).';

    public function handle(TelegramClient $telegram): int
    {
        try {
            $telegram->sendMessage(
                $this->argument('chat_id'),
                'nafas. · Pesan uji. Bila pesan ini muncul, bot dan chat ID sudah benar.'
            );
        } catch (TelegramException $e) {
            $this->error('Gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Pesan uji terkirim.');

        return self::SUCCESS;
    }
}