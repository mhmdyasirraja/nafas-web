<x-app-layout title="Pemberitahuan">
    @if ($devices->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center">
            <p class="font-medium text-gray-900">Belum ada perangkat</p>
            <p class="mt-1 text-sm text-gray-500">Pengaturan Telegram dibuat per perangkat. Daftarkan perangkat dulu.</p>
            <a href="{{ route('devices.index') }}" class="mt-4 inline-block text-sm font-medium text-emerald-700 hover:underline">
                Ke halaman Perangkat
            </a>
        </div>
    @else
        <div class="space-y-6">
            <form method="GET" action="{{ route('notifications') }}" class="max-w-sm">
                <label for="device" class="block text-sm font-medium text-gray-700">Perangkat</label>
                <select id="device" name="device" x-on:change="$el.form.submit()"
                        class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
                    @foreach ($devices as $d)
                        <option value="{{ $d->id }}" @selected($d->is($device))>
                            {{ $d->name }}@if ($d->location) · {{ $d->location }}@endif
                        </option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="mt-2 text-sm underline">Tampilkan</button></noscript>
            </form>

            <section class="rounded-xl border border-gray-200 bg-white p-5" aria-labelledby="telegram-heading">
                <h2 id="telegram-heading" class="text-base font-semibold text-gray-900">Koneksi Telegram</h2>
                @if ($device->telegram_chat_id)
                    <p class="mt-2 text-sm text-gray-600">
                        Terhubung. Peringatan dikirim ke chat ID
                        <span class="font-mono text-gray-900">{{ $device->telegram_chat_id }}</span>.
                    </p>
                @else
                    <p class="mt-2 text-sm text-gray-600">
                        Belum terhubung. Isi chat ID Telegram agar peringatan bisa dikirim.
                    </p>
                @endif
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5" aria-labelledby="types-heading">
                <h2 id="types-heading" class="text-base font-semibold text-gray-900">Jenis peringatan</h2>
                <dl class="mt-3 divide-y divide-gray-100 text-sm">
                    <div class="flex items-center justify-between py-2">
                        <dt class="text-gray-700">
                            Peringatan Waspada <span class="text-gray-500">(mulai {{ $device->warning_ppm }} ppm)</span>
                        </dt>
                        <dd class="font-medium {{ $device->notify_on_warning ? 'text-emerald-700' : 'text-gray-500' }}">
                            {{ $device->notify_on_warning ? 'Aktif' : 'Nonaktif' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <dt class="text-gray-700">
                            Peringatan Bahaya <span class="text-gray-500">(di atas {{ $device->danger_ppm }} ppm)</span>
                        </dt>
                        <dd class="font-medium {{ $device->notify_on_danger ? 'text-emerald-700' : 'text-gray-500' }}">
                            {{ $device->notify_on_danger ? 'Aktif' : 'Nonaktif' }}
                        </dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-gray-500">
                    Jeda minimum {{ $cooldownMinutes }} menit per status. Peringatan Bahaya tidak tertahan jeda Waspada.
                </p>
            </section>
        </div>
    @endif
</x-app-layout>