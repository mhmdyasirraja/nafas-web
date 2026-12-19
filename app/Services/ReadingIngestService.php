<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Enums\SensorStatus;
use App\Models\Device;
use App\Models\SensorReading;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu pintu pemrosesan pembacaan dari perangkat: simpan, perbarui perangkat, catat peristiwa, picu Telegram.
 * Level yang disimpan = yang lebih parah antara level dari alat dan level hitungan server (ppm + ambang
 * perangkat); alat hanya bisa menaikkan, tidak bisa menurunkan. Sensor tidak valid = ppm dan level null.
 */
class ReadingIngestService
{
    public function __construct(private readonly AlertDispatcher $alerts)
    {
    }

    public function ingest(
        Device $device,
        ?float $ppm,
        ?AlertLevel $level,
        SensorStatus $sensor,
        ?CarbonInterface $at = null,
        ?int $adc = null,
        ?string $firmware = null,
    ): SensorReading {
        $at ??= now();

        // Pengaturan terbaru (chat ID, toggle, last_seen_at) dari database: instance yang dipakai berulang bisa basi.
        $device->refresh();

        $wasOnline = $device->isOnline();
        $previousSensor = $device->sensor_status;
        // Level valid terakhir: pembacaan tanpa level (sensor tidak valid) tidak dihitung sebagai perubahan status.
        $previousLevel = $device->readings()->whereNotNull('status_level')->latest('recorded_at')->first()?->status_level;

        // Nilai yang diklasifikasi harus sama dengan yang tersimpan: kolom co_ppm hanya 2 desimal.
        $ppm = $ppm !== null ? round($ppm, 2) : null;

        // Sensor tidak valid: simpan null, bukan 0 yang terbaca "Aman". Level dari alat tidak lagi syarat.
        $usable = $sensor === SensorStatus::Ok && $ppm !== null;

        if ($usable) {
            $serverLevel = AlertLevel::fromPpm($ppm, $device->warning_ppm, $device->danger_ppm);

            if ($level !== null && $level !== $serverLevel) {
                Log::warning('Level alat berbeda dari hitungan server; memakai yang lebih parah.', [
                    'device' => $device->device_code,
                    'ppm' => $ppm,
                    'reported' => $level->value,
                    'server' => $serverLevel->value,
                ]);
            }

            $level = $level === null ? $serverLevel : $serverLevel->moreSevereThan($level);
        } else {
            $level = null;
        }

        $reading = $device->readings()->create([
            'adc_value' => $adc,
            'co_ppm' => $usable ? $ppm : null,
            'status_level' => $usable ? $level->value : null,
            'sensor_status' => $sensor->value,
            'recorded_at' => $at,
        ]);

        $device->forceFill([
            'last_seen_at' => $at,
            'sensor_status' => $sensor->value,
            'firmware_version' => $firmware ?? $device->firmware_version,
        ])->save();

        if (!$wasOnline) {
            $this->event($device, 'connected', 'Perangkat terhubung', $at);
        }

        if ($previousSensor !== null && $previousSensor !== $sensor) {
            $this->event($device, 'sensor_status_changed', 'Sensor: ' . $sensor->label(), $at);
        }

        if ($usable && $previousLevel !== null && $previousLevel !== $level) {
            $this->event($device, 'status_changed', match ($level) {
                AlertLevel::Aman => 'Status kembali Aman',
                AlertLevel::Waspada => 'Waspada · CO meningkat',
                AlertLevel::Bahaya => 'Bahaya · Alarm diaktifkan',
            }, $at, $level, $ppm);
        }

        if ($usable && $level !== AlertLevel::Aman) {
            $this->notify($device, $level, $ppm, $at);
        }

        return $reading;
    }

    private function notify(Device $device, AlertLevel $level, float $ppm, CarbonInterface $at): void
    {
        try {
            $this->alerts->handle($device, $level, $ppm, $at);
        } catch (Throwable $e) {
            // Gagal mengurus peringatan tidak boleh membuat pembacaan hilang atau permintaan alat gagal.
            report($e);
        }
    }

    private function event(Device $device, string $type, string $message, CarbonInterface $at, ?AlertLevel $level = null, ?float $ppm = null): void
    {
        $device->events()->create([
            'type' => $type,
            'level' => $level?->value,
            'co_ppm' => $ppm,
            'message' => $message,
            'occurred_at' => $at,
        ]);
    }
}