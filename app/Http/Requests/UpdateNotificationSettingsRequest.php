<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    // Bag sendiri, supaya tidak bercampur dengan error modal di halaman Perangkat.
    protected $errorBag = 'notificationSettings';

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('device'));
    }

    /**
     * Hanya tiga field Telegram. `sometimes`: tiap field boleh dikirim sendirian (switch dan modal
     * "Ubah penerima" nanti memakai request yang sama). Ambang, interval, dan buzzer sengaja tidak ada di sini,
     * jadi `config_version` tidak pernah naik lewat jalur ini.
     */
    public function rules(): array
    {
        return [
            // Sama dengan StoreDeviceRequest. Nilai kosong = putuskan Telegram (null).
            'telegram_chat_id' => ['sometimes', 'nullable', 'regex:/^-?\d{1,31}$/'],
            'notify_on_warning' => ['sometimes', 'boolean'],
            'notify_on_danger' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['telegram_chat_id' => 'Telegram chat ID'];
    }

    public function messages(): array
    {
        return ['telegram_chat_id.regex' => 'Chat ID harus berupa angka (grup boleh diawali tanda minus).'];
    }
}