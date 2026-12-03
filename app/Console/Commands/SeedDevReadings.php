<?php

namespace App\Console\Commands;

use App\Enums\AlertLevel;
use App\Enums\SensorStatus;
use App\Models\Device;
use App\Models\SensorReading;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SeedDevReadings extends Command
{
    protected $signature = 'dev:seed-readings
        {device : ID perangkat}
        {--days=7 : Jumlah hari ke belakang}
        {--interval=5 : Jarak antar pembacaan (detik)}
        {--fresh : Hapus dulu pembacaan lama milik perangkat ini}';

    protected $description = 'Isi pembacaan sintetis padat untuk uji grafik dan performa (khusus lokal).';

    public function handle(): int
    {
        // Pengaman: APP_ENV=production di cPanel membuat command ini menolak jalan.
        if (app()->isProduction()) {
            $this->error('Command ini tidak boleh dijalankan di produksi.');

            return self::FAILURE;
        }

        $device = Device::findOrFail($this->argument('device'));
        $days = max(1, (int) $this->option('days'));
        $interval = max(1, (int) $this->option('interval'));

        if ($this->option('fresh')) {
            SensorReading::where('device_id', $device->id)->delete();
        }

        $end = CarbonImmutable::now()->startOfSecond();
        $start = $end->subDays($days);
        $total = intdiv($days * 86400, $interval) + 1;

        // Perangkat "mati" 5 s/d 4 jam lalu: tidak ada baris sama sekali (celah di grafik).
        $offlineFrom = $end->subHours(5);
        $offlineTo = $end->subHours(4);
        // Sensor error 9 jam lalu selama 10 menit: baris ada, tetapi ppm dan status null.
        $errorFrom = $end->subHours(9);
        $errorTo = $errorFrom->addMinutes(10);

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $buffer = [];
        $inserted = 0;

        for ($ts = $start; $ts <= $end; $ts = $ts->addSeconds($interval)) {
            $bar->advance();

            if ($ts >= $offlineFrom && $ts < $offlineTo) {
                continue;
            }

            $isError = $ts >= $errorFrom && $ts < $errorTo;

            if ($isError) {
                $row = [
                    'adc_value' => null,
                    'co_ppm' => null,
                    'status_level' => null,
                    'sensor_status' => 'error',
                ];
            } else {
                $ppm = $this->ppmAt($ts);
                $row = [
                    'adc_value' => (int) (400 + $ppm * 2),
                    'co_ppm' => $ppm,
                    'status_level' => AlertLevel::fromPpm($ppm, $device->warning_ppm, $device->danger_ppm)->value,
                    'sensor_status' => SensorStatus::Ok->value,
                ];
            }

            $buffer[] = ['device_id' => $device->id, ...$row, 'recorded_at' => $ts->toDateTimeString()];

            if (count($buffer) >= 1000) {
                SensorReading::insert($buffer);
                $inserted += count($buffer);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            SensorReading::insert($buffer);
            $inserted += count($buffer);
        }

        $device->forceFill([
            'last_seen_at' => $end,
            'sensor_status' => SensorStatus::Ok->value,
        ])->save();

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai: {$inserted} baris untuk {$device->device_code} ({$days} hari).");

        return self::SUCCESS;
    }

    /** Baseline aman + episode lonjakan 12 menit tiap 6 jam (deterministik terhadap jam). */
    private function ppmAt(CarbonImmutable $ts): float
    {
        $minuteInCycle = intdiv($ts->getTimestamp() % 21600, 60);

        return match (true) {
            $minuteInCycle < 4 => random_int(2000, 3000) / 100,   // naik: Waspada
            $minuteInCycle < 8 => random_int(4000, 13000) / 100,  // puncak: Bahaya
            $minuteInCycle < 12 => random_int(2000, 3000) / 100,  // turun: Waspada
            default => random_int(900, 1400) / 100,               // normal: Aman
        };
    }
}