<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Akses sudah dijaga middleware 'auth'. Policy ditambah saat edit/hapus.
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:20'],
            'location' => ['nullable', 'string', 'max:60'],
            'wifi_ssid' => ['nullable', 'string', 'max:32'],
            'telegram_chat_id' => ['nullable', 'regex:/^-?\d{1,31}$/'],
            'warning_ppm' => ['required', 'integer', 'between:0,1000', 'lt:danger_ppm'],
            'danger_ppm' => ['required', 'integer', 'between:0,1000'],
            'send_interval_seconds' => ['required', 'integer', 'between:5,3600'],
            'buzzer_max_seconds' => ['required', 'integer', 'between:5,300'],
            'notify_on_warning' => ['required', 'boolean'],
            'notify_on_danger' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama perangkat',
            'location' => 'lokasi',
            'wifi_ssid' => 'SSID WiFi',
            'telegram_chat_id' => 'Telegram chat ID',
            'warning_ppm' => 'ambang Waspada',
            'danger_ppm' => 'ambang Bahaya',
            'send_interval_seconds' => 'interval kirim',
            'buzzer_max_seconds' => 'durasi buzzer maksimum',
        ];
    }

    public function messages(): array
    {
        return [
            'warning_ppm.lt' => 'Ambang Waspada harus lebih kecil dari ambang Bahaya.',
            'telegram_chat_id.regex' => 'Chat ID harus berupa angka (grup boleh diawali tanda minus).',
        ];
    }
}