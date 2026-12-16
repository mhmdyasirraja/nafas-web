<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\TelegramClient;
use App\Services\TelegramException;
use Illuminate\Console\Command;

class TelegramTestMessage extends Command
{
    protected $signature = 'nafas:telegram-test {device : ID perangkat}';

    protected $description = 'Kirim pesan uji ke chat ID Telegram sebuah perangkat (memastikan token dan chat ID benar)';

    public function handle(TelegramClient $telegram): int
    {
        $device = Device::find($this->argument('device'));

        if ($device === null) {
            $this->error('Perangkat tidak ditemukan.');

            return self::FAILURE;
        }

        if (blank($device->telegram_chat_id)) {
            $this->error("Perangkat {$device->name} belum punya Telegram chat ID. Isi lewat halaman Perangkat.");

            return self::FAILURE;
        }

        try {
            $telegram->sendMessage(
                $device->telegram_chat_id,
                "nafas. · Tes koneksi\nPerangkat: {$device->name}\nJika pesan ini sampai, notifikasi Telegram siap dipakai."
            );
        } catch (TelegramException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Terkirim ke chat ID ••••'.substr($device->telegram_chat_id, -4).'. Cek aplikasi Telegram.');

        return self::SUCCESS;
    }
}