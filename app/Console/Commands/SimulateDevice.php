<?php

namespace App\Console\Commands;

use App\Enums\SensorStatus;
use App\Models\Device;
use App\Support\DeviceSimulator;
use Illuminate\Console\Command;

class SimulateDevice extends Command
{
    protected $signature = 'dev:simulate-device {device : ID perangkat} {--ppm=12 : CO dasar (ppm)} {--interval= : Detik antar kiriman (default: send_interval_seconds)} {--sensor=ok : Status sensor: ok, warming_up, atau error}';

    protected $description = 'Simulasi perangkat online: menulis pembacaan dan last_seen_at tiap interval (khusus lokal)';

    public function handle(DeviceSimulator $simulator): int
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

        $sensor = SensorStatus::tryFrom((string) $this->option('sensor'));

        if ($sensor === null) {
            $this->error('--sensor harus ok, warming_up, atau error.');

            return self::FAILURE;
        }

        $interval = max(1, (int) ($this->option('interval') ?: $device->send_interval_seconds));
        $base = (float) $this->option('ppm');
        $this->info("Mensimulasikan {$device->name} tiap {$interval} detik (sensor: {$sensor->value}). Tekan Ctrl+C untuk berhenti.");

        while (true) {
            $ppm = max(0, round($base + random_int(-15, 15) / 10, 2));
            $reading = $simulator->send($device, $ppm, $sensor);

            $detail = $reading->status_level === null
                ? "sensor {$sensor->value}, tanpa pembacaan valid"
                : "{$reading->co_ppm} ppm · {$reading->status_level->value}";

            $this->line(now()->format('H:i:s').' '.$detail);
            sleep($interval);
        }
    }
}