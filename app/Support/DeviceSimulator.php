<?php

namespace App\Support;

use App\Enums\AlertLevel;
use App\Enums\SensorStatus;
use App\Models\Device;
use App\Models\SensorReading;
use App\Services\ReadingIngestService;

/**
 * Alat bantu pengembangan lokal: meniru satu kiriman dari perangkat. Seluruh pemrosesannya
 * lewat ReadingIngestService, jalur yang sama dengan API ingest (Tahap 4).
 */
final class DeviceSimulator
{
    public function __construct(private readonly ReadingIngestService $ingest) {}

    public function send(Device $device, float $ppm, SensorStatus $sensor = SensorStatus::Ok): SensorReading
    {
        // Meniru ESP32: perangkat yang menentukan level dari ambangnya sendiri (sumber kebenaran = alat).
        $level = AlertLevel::fromPpm($ppm, $device->warning_ppm, $device->danger_ppm);

        return $this->ingest->ingest($device, $ppm, $level, $sensor);
    }
}