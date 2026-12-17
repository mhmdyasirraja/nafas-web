<?php

namespace App\Http\Controllers\Api;

use App\Enums\AlertLevel;
use App\Enums\SensorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReadingRequest;
use App\Models\Device;
use App\Services\ReadingIngestService;
use Illuminate\Http\JsonResponse;

class ReadingController extends Controller
{
    public function __invoke(StoreReadingRequest $request, ReadingIngestService $ingest): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $data = $request->validated();

        $sensor = SensorStatus::from($data['sensor_status']);
        $usable = $sensor === SensorStatus::Ok;

        $ingest->ingest(
            device: $device,
            ppm: $usable ? (float) $data['kadar_co_ppm'] : null,
            // Keputusan: level dipercaya dari alat (sumber kebenaran = ESP32; Telegram sepakat dengan buzzer).
            level: $usable ? AlertLevel::from($data['status_level']) : null,
            sensor: $sensor,
            adc: isset($data['nilai_adc']) ? (int) $data['nilai_adc'] : null,
            firmware: $data['firmware_version'] ?? null,
        );

        $response = ['server_time' => now()->toIso8601String()];

        // Service sudah me-refresh $device, jadi config di sini yang terbaru. Dikirim hanya bila alat
        // belum punya versi itu (tidak mengirim config_version, atau berbeda).
        if (($data['config_version'] ?? null) === null || (int) $data['config_version'] !== $device->config_version) {
            $response['config'] = [
                'config_version' => $device->config_version,
                'warning_ppm' => $device->warning_ppm,
                'danger_ppm' => $device->danger_ppm,
                'send_interval_seconds' => $device->send_interval_seconds,
                'buzzer_max_seconds' => $device->buzzer_max_seconds,
            ];
        }

        return response()->json($response, 201);
    }
}