<x-modal name="add-device" :show="$errors->isNotEmpty()" maxWidth="2xl" focusable>
    <form method="POST" action="{{ route('devices.store') }}" class="max-h-[85vh] space-y-6 overflow-y-auto p-6">
        @csrf

        <h2 class="text-lg font-medium text-gray-900">Tambah perangkat</h2>

        <div>
            <x-input-label for="name" value="Nama perangkat" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required
                maxlength="20" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="location" value="Lokasi (opsional)" />
            <x-text-input id="location" name="location" type="text" class="mt-1 block w-full" :value="old('location')"
                maxlength="60" />
            <x-input-error :messages="$errors->get('location')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="wifi_ssid" value="SSID WiFi (catatan saja, opsional)" />
            <x-text-input id="wifi_ssid" name="wifi_ssid" type="text" class="mt-1 block w-full"
                :value="old('wifi_ssid')" maxlength="32" />
            <p class="mt-1 text-xs text-gray-500">Password WiFi tidak disimpan di server. Isi di firmware alat.</p>
            <x-input-error :messages="$errors->get('wifi_ssid')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="telegram_chat_id" value="Telegram chat ID (opsional)" />
            <x-text-input id="telegram_chat_id" name="telegram_chat_id" type="text" inputmode="numeric"
                class="mt-1 block w-full" :value="old('telegram_chat_id')" />
            <x-input-error :messages="$errors->get('telegram_chat_id')" class="mt-2" />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <x-input-label for="warning_ppm" value="Ambang Waspada (ppm)" />
                <x-text-input id="warning_ppm" name="warning_ppm" type="number" min="0" max="1000"
                    class="mt-1 block w-full" :value="old('warning_ppm', 18)" required />
                <x-input-error :messages="$errors->get('warning_ppm')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="danger_ppm" value="Ambang Bahaya (ppm)" />
                <x-text-input id="danger_ppm" name="danger_ppm" type="number" min="0" max="1000"
                    class="mt-1 block w-full" :value="old('danger_ppm', 35)" required />
                <x-input-error :messages="$errors->get('danger_ppm')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="send_interval_seconds" value="Interval kirim (detik)" />
                <x-text-input id="send_interval_seconds" name="send_interval_seconds" type="number" min="5" max="3600"
                    class="mt-1 block w-full" :value="old('send_interval_seconds', 5)" required />
                <x-input-error :messages="$errors->get('send_interval_seconds')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="buzzer_max_seconds" value="Durasi buzzer maksimum (detik)" />
                <x-text-input id="buzzer_max_seconds" name="buzzer_max_seconds" type="number" min="5" max="300"
                    class="mt-1 block w-full" :value="old('buzzer_max_seconds', 60)" required />
                <x-input-error :messages="$errors->get('buzzer_max_seconds')" class="mt-2" />
            </div>
        </div>

        <fieldset class="space-y-2">
            <legend class="text-sm font-medium text-gray-700">Notifikasi Telegram</legend>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="notify_on_warning" value="0">
                <input type="checkbox" name="notify_on_warning" value="1" @checked(old('notify_on_warning', 1))
                    class="rounded border-gray-300">
                Peringatan Waspada
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="notify_on_danger" value="0">
                <input type="checkbox" name="notify_on_danger" value="1" @checked(old('notify_on_danger', 1))
                    class="rounded border-gray-300">
                Peringatan Bahaya
            </label>
        </fieldset>

        <div class="flex items-center justify-end gap-3">
            <button type="button" x-on:click="$dispatch('close')"
                class="text-sm text-gray-600 hover:text-gray-900">Batal</button>
            <button type="submit"
                class="rounded-lg bg-sidebar px-4 py-2 text-sm font-medium text-white hover:opacity-90">Simpan
                perangkat</button>
        </div>
    </form>
</x-modal>