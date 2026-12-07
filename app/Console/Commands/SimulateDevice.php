<?php

namespace App\Console\Commands;

use App\Enums\AlertLevel;
use App\Models\Device;
use Illuminate\Console\Command;

class SimulateDevice extends Command
{
    protected $signature = 'dev:simulate-device {device : ID perangkat} {--ppm=12 : CO dasar (ppm)} {--interval= : Detik antar kiriman (default: send_interval_seconds)}';

    protected $description = 'Simulasi perangkat online: menulis pembacaan dan last_seen_at tiap interval (khusus lokal)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Command ini hanya untuk lokal.');

            return self::FAILURE;
        }

        $device = Device::find($this->argument('device'));
        if ($device === null) {
            $this->error('Perangkat tidak ditemukan.');

            return self::FAILURE;
        }

        $interval = max(1, (int) ($this->option('interval') ?: $device->send_interval_seconds));
        $base = (float) $this->option('ppm');
        $this->info("Mensimulasikan {$device->name} tiap {$interval} detik. Tekan Ctrl+C untuk berhenti.");

        $device->events()->create(['type' => 'connected', 'message' => 'Perangkat terhubung', 'occurred_at' => now()]);
        $lastLevel = null;

        while (true) {
            $ppm = max(0, round($base + random_int(-15, 15) / 10, 2));
            $level = AlertLevel::fromPpm($ppm, $device->warning_ppm, $device->danger_ppm);

            $device->readings()->create([
                'co_ppm' => $ppm,
                'status_level' => $level,
                'sensor_status' => 'ok',
                'recorded_at' => now(),
            ]);
            $device->forceFill(['last_seen_at' => now(), 'sensor_status' => 'ok'])->save();

            // Event hanya saat level berubah (meniru yang nanti dilakukan API ingest).
            if ($lastLevel !== null && $level !== $lastLevel) {
                $device->events()->create([
                    'type' => 'status_changed',
                    'level' => $level->value,
                    'co_ppm' => $ppm,
                    'message' => match ($level) {
                        AlertLevel::Aman => 'Status kembali Aman',
                        AlertLevel::Waspada => 'Waspada · CO meningkat',
                        AlertLevel::Bahaya => 'Bahaya · Alarm diaktifkan',
                    },
                    'occurred_at' => now(),
                ]);
            }
            $lastLevel = $level;

            $this->line(now()->format('H:i:s')." {$ppm} ppm · {$level->value}");
            sleep($interval);
        }
    }
}