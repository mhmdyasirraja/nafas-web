@php
    // old() hanya berlaku untuk perangkat yang barusan gagal divalidasi.
    $failed = (int) old('_editing') === $device->id;
    $bag = $errors->getBag('updateDevice');
    $val = fn(string $key) => $failed ? old($key) : $device->{$key};
@endphp

<x-modal :name="'edit-device-' . $device->id" :show="$failed && $bag->isNotEmpty()" maxWidth="2xl" focusable>
    <form method="POST" action="{{ route('devices.update', $device) }}"
        class="max-h-[85vh] space-y-6 overflow-y-auto p-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="_editing" value="{{ $device->id }}">

        <h2 class="text-lg font-medium text-gray-900">Ubah perangkat <span
                class="text-gray-500">{{ $device->device_code }}</span></h2>

        <div>
            <x-input-label :for="'name-' . $device->id" value="Nama perangkat" />
            <x-text-input :id="'name-' . $device->id" name="name" type="text" class="mt-1 block w-full"
                :value="$val('name')" required maxlength="20" />
            <x-input-error :messages="$bag->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label :for="'location-' . $device->id" value="Lokasi (opsional)" />
            <x-text-input :id="'location-' . $device->id" name="location" type="text" class="mt-1 block w-full"
                :value="$val('location')" maxlength="60" />
            <x-input-error :messages="$bag->get('location')" class="mt-2" />
        </div>

        <div>
            <x-input-label :for="'wifi_ssid-' . $device->id" value="SSID WiFi (catatan saja, opsional)" />
            <x-text-input :id="'wifi_ssid-' . $device->id" name="wifi_ssid" type="text" class="mt-1 block w-full"
                :value="$val('wifi_ssid')" maxlength="32" />
            <x-input-error :messages="$bag->get('wifi_ssid')" class="mt-2" />
        </div>

        <div>
            <x-input-label :for="'telegram_chat_id-' . $device->id" value="Telegram chat ID (opsional)" />
            <x-text-input :id="'telegram_chat_id-' . $device->id" name="telegram_chat_id" type="text" inputmode="numeric"
                class="mt-1 block w-full" :value="$val('telegram_chat_id')" />
            <x-input-error :messages="$bag->get('telegram_chat_id')" class="mt-2" />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <x-input-label :for="'warning_ppm-' . $device->id" value="Ambang Waspada (ppm)" />
                <x-text-input :id="'warning_ppm-' . $device->id" name="warning_ppm" type="number" min="0" max="1000"
                    class="mt-1 block w-full" :value="$val('warning_ppm')" required />
                <x-input-error :messages="$bag->get('warning_ppm')" class="mt-2" />
            </div>
            <div>
                <x-input-label :for="'danger_ppm-' . $device->id" value="Ambang Bahaya (ppm)" />
                <x-text-input :id="'danger_ppm-' . $device->id" name="danger_ppm" type="number" min="0" max="1000"
                    class="mt-1 block w-full" :value="$val('danger_ppm')" required />
                <x-input-error :messages="$bag->get('danger_ppm')" class="mt-2" />
            </div>
            <div>
                <x-input-label :for="'send_interval_seconds-' . $device->id" value="Interval kirim (detik)" />
                <x-text-input :id="'send_interval_seconds-' . $device->id" name="send_interval_seconds" type="number"
                    min="5" max="3600" class="mt-1 block w-full" :value="$val('send_interval_seconds')" required />
                <x-input-error :messages="$bag->get('send_interval_seconds')" class="mt-2" />
            </div>
            <div>
                <x-input-label :for="'buzzer_max_seconds-' . $device->id" value="Durasi buzzer maksimum (detik)" />
                <x-text-input :id="'buzzer_max_seconds-' . $device->id" name="buzzer_max_seconds" type="number" min="5"
                    max="300" class="mt-1 block w-full" :value="$val('buzzer_max_seconds')" required />
                <x-input-error :messages="$bag->get('buzzer_max_seconds')" class="mt-2" />
            </div>
        </div>

        <fieldset class="space-y-2">
            <legend class="text-sm font-medium text-gray-700">Notifikasi Telegram</legend>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="notify_on_warning" value="0">
                <input type="checkbox" name="notify_on_warning" value="1" @checked($val('notify_on_warning'))
                    class="rounded border-gray-300">
                Peringatan Waspada
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="notify_on_danger" value="0">
                <input type="checkbox" name="notify_on_danger" value="1" @checked($val('notify_on_danger'))
                    class="rounded border-gray-300">
                Peringatan Bahaya
            </label>
        </fieldset>

        <div class="flex items-center justify-end gap-3">
            <button type="button" x-on:click="$dispatch('close')"
                class="text-sm text-gray-600 hover:text-gray-900">Batal</button>
            <button type="submit"
                class="rounded-lg bg-sidebar px-4 py-2 text-sm font-medium text-white hover:opacity-90">Simpan
                perubahan</button>
        </div>
    </form>
</x-modal>