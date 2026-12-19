<?php

namespace App\Console\Commands;

use App\Enums\AlertLevel;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SimulateApi extends Command
{
    protected $signature = 'dev:simulate-api
        {code : Kode perangkat, mis. CO-001}
        {--token= : Token perangkat (kosong = ditanya, tidak masuk riwayat shell)}
        {--url= : Basis URL (default APP_URL)}
        {--ppm=12 : Kadar CO yang dikirim}
        {--interval=5 : Jeda antar kiriman, detik}
        {--sensor=ok : ok | warming_up | error}
        {--count=0 : Jumlah kiriman (0 = sampai dihentikan)}';

    protected $description = 'Dev: meniru ESP32 menembak POST /api/v1/readings lewat HTTP sungguhan';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Command ini hanya untuk lingkungan lokal.');

            return self::FAILURE;
        }

        $sensor = (string) $this->option('sensor');

        if (! in_array($sensor, ['ok', 'warming_up', 'error'], true)) {
            $this->error('Opsi --sensor harus ok, warming_up, atau error.');

            return self::FAILURE;
        }

        $token = (string) ($this->option('token') ?: $this->secret('Token perangkat'));

        if (blank($token)) {
            $this->error('Token wajib diisi.');

            return self::FAILURE;
        }

        $url = rtrim((string) ($this->option('url') ?: config('app.url')), '/').'/api/v1/readings';
        $code = (string) $this->argument('code');
        $ppm = (float) $this->option('ppm');
        $interval = max(1, (int) $this->option('interval'));
        $count = max(0, (int) $this->option('count'));

        // Meniru ESP32: mulai dengan ambang bawaan dan tanpa config_version,
        // lalu menyimpan config dari respons server.
        $warning = 18;
        $danger = 35;
        $configVersion = null;
        $sent = 0;

        $this->info("Menembak {$url} sebagai {$code} (Ctrl+C untuk berhenti)");

        while ($count === 0 || $sent < $count) {
            $payload = ['kode_perangkat' => $code, 'sensor_status' => $sensor, 'firmware_version' => 'sim-0.1'];

            if ($sensor === 'ok') {
                $payload['nilai_adc'] = min(4095, (int) round($ppm * 18));
                $payload['kadar_co_ppm'] = $ppm;
                $payload['status_level'] = AlertLevel::fromPpm($ppm, $warning, $danger)->value;
            }

            if ($configVersion !== null) {
                $payload['config_version'] = $configVersion;
            }

            try {
                $response = Http::withToken($token)->acceptJson()->asJson()->timeout(10)->post($url, $payload);
            } catch (ConnectionException) {
                $this->error('Tidak bisa terhubung ke server. Pastikan `composer run dev` hidup dan --url / APP_URL benar.');

                return self::FAILURE;
            }

            $status = $response->status();

            if ($status === 401) {
                $this->error('401: token ditolak. Berhenti.');

                return self::FAILURE;
            }

            if ($status === 422) {
                $this->error('422: validasi gagal.');
                $this->line(json_encode($response->json('errors'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                return self::FAILURE;
            }

            if ($status === 429) {
                $wait = max(1, (int) $response->header('Retry-After'));
                $this->warn("429: kena batas laju, menunggu {$wait} detik.");
                sleep($wait);

                continue; // tidak dihitung sebagai kiriman
            }

            $sent++;

            if ($status !== 201) {
                $this->warn("#{$sent} status {$status} (tidak terduga).");
            } else {
                $this->line(sprintf('#%d %s ppm=%s level=%s -> 201', $sent, $sensor, $sensor === 'ok' ? $ppm : '-', $payload['status_level'] ?? '-'));

                $config = $response->json('config');

                if (is_array($config)) {
                    $warning = (int) $config['warning_ppm'];
                    $danger = (int) $config['danger_ppm'];
                    $configVersion = (int) $config['config_version'];
                    $this->info("   config v{$configVersion} diterima (waspada {$warning}, bahaya {$danger})");
                }
            }

            if ($count === 0 || $sent < $count) {
                sleep($interval);
            }
        }

        return self::SUCCESS;
    }
}