<?php

namespace App\Http\Requests;

use App\Enums\SensorStatus;
use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Autentikasi sudah dilakukan middleware device.auth.
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Device $device */
        $device = $this->attributes->get('device');
        $sensorOk = fn(): bool => $this->input('sensor_status') === 'ok';

        return [
            'kode_perangkat' => ['required', 'string', Rule::in([$device->device_code])],
            'sensor_status' => ['required', Rule::enum(SensorStatus::class)],
            // ESP32 12-bit: 0 sampai 4095. Wajib hanya bila sensor normal.
            'nilai_adc' => [Rule::requiredIf($sensorOk), 'nullable', 'integer', 'between:0,4095'],
            'kadar_co_ppm' => [Rule::requiredIf($sensorOk), 'nullable', 'numeric', 'between:0,5000'],
            // Hanya klaim alat: opsional dan toleran. ppm adalah data utama; label yang aneh tidak boleh
            // membuat pembacaan ditolak. Nilai yang tidak dikenal diabaikan di controller.
            'status_level' => ['nullable', 'string', 'max:20'],
            'config_version' => ['nullable', 'integer', 'min:0'],
            'firmware_version' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['kode_perangkat.in' => 'Kode perangkat tidak cocok dengan token.'];
    }
}