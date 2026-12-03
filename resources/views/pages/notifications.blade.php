<x-app-layout title="Pemberitahuan">
    @if ($devices->isEmpty())
        <div class="mx-auto max-w-3xl rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center">
            <p class="font-medium text-gray-900">Belum ada perangkat</p>
            <p class="mt-1 text-sm text-gray-500">Pengaturan Telegram dibuat per perangkat. Daftarkan perangkat dulu.</p>
            <a href="{{ route('devices.index') }}"
               class="mt-4 inline-block text-sm font-medium text-emerald-700 hover:underline">
                Ke halaman Perangkat
            </a>
        </div>
    @else
        @php
            $chatId = $device->telegram_chat_id;
            $maskedChatId = $chatId ? '•••• '.substr($chatId, -4) : null;
            // Contoh pesan: selalu di atas ambang Bahaya perangkat ini, supaya konsisten dengan konfigurasi.
            $samplePpm = $device->danger_ppm + 10;
        @endphp

        <div class="mx-auto max-w-6xl space-y-6">
            {{-- Header + selector perangkat --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900">Pemberitahuan &amp; Telegram</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Atur cara perangkat memberi kabar, tanpa kehilangan sinyal penting.
                    </p>
                </div>

                <form method="GET" action="{{ route('notifications') }}" class="sm:w-72">
                    <label for="device" class="sr-only">Perangkat</label>
                    <select id="device" name="device" x-on:change="$el.form.submit()"
                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                        @foreach ($devices as $d)
                            <option value="{{ $d->id }}" @selected($d->is($device))>
                                {{ $d->name }}@if ($d->location) · {{ $d->location }}@endif
                            </option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="mt-2 text-sm underline">Tampilkan</button></noscript>
                </form>
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                {{-- Kolom kiri --}}
                <div class="space-y-6 lg:col-span-3">

                    {{-- Koneksi Telegram --}}
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="telegram-heading">
                        <div class="flex items-center justify-between gap-3 px-5 pt-5">
                            <h3 id="telegram-heading" class="text-sm font-semibold text-gray-900">Koneksi Telegram</h3>
                            @if ($chatId)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                    Terhubung
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-gray-400" aria-hidden="true"></span>
                                    Belum terhubung
                                </span>
                            @endif
                        </div>

                        <div class="px-5 pb-5 pt-4">
                            <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-gray-900">Penerima Telegram</p>
                                    <p class="mt-0.5 truncate font-mono text-xs text-gray-500">
                                        @if ($maskedChatId)
                                            ID {{ $maskedChatId }}
                                        @else
                                            Belum ada chat ID
                                        @endif
                                    </p>
                                </div>
                                <a href="{{ route('devices.index') }}"
                                   class="shrink-0 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                    Ubah penerima
                                </a>
                            </div>

                            <p class="mt-4 text-xs leading-relaxed text-gray-500">
                                Pesan memuat lokasi, status, konsentrasi CO, dan waktu pembacaan.
                                Tetap ikuti alarm perangkat meski pesan belum diterima.
                            </p>
                        </div>
                    </section>

                    {{-- Pemicu pesan --}}
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="trigger-heading">
                        <div class="px-5 pt-5">
                            <h3 id="trigger-heading" class="text-sm font-semibold text-gray-900">Pemicu pesan</h3>
                        </div>

                        <dl class="mt-3 divide-y divide-gray-100 border-t border-gray-100 px-5">
                            <div class="flex items-center justify-between gap-4 py-4">
                                <div>
                                    <dt class="text-sm font-medium text-gray-900">Peringatan Waspada</dt>
                                    <dd class="mt-0.5 text-xs text-gray-500">
                                        Kirim saat perangkat melaporkan status Waspada (mulai {{ $device->warning_ppm }} ppm).
                                    </dd>
                                </div>
                                @if ($device->notify_on_warning)
                                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">Nonaktif</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-4 py-4">
                                <div>
                                    <dt class="text-sm font-medium text-gray-900">Peringatan Bahaya</dt>
                                    <dd class="mt-0.5 text-xs text-gray-500">
                                        Kirim saat status menjadi Bahaya (di atas {{ $device->danger_ppm }} ppm), termasuk setelah Waspada.
                                    </dd>
                                </div>
                                @if ($device->notify_on_danger)
                                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">Nonaktif</span>
                                @endif
                            </div>
                        </dl>

                        {{-- Jeda per status --}}
                        <div class="m-5 mt-2 flex gap-3 rounded-lg bg-gray-50 p-4">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                            </svg>
                            <div>
                                <p class="text-xs font-semibold text-gray-900">Jeda per status: minimum {{ $cooldownMinutes }} menit</p>
                                <p class="mt-1 text-xs leading-relaxed text-gray-500">
                                    Waspada dan Bahaya memiliki jeda terpisah. Pesan dengan status yang sama dibatasi
                                    minimal {{ $cooldownMinutes }} menit; pesan Bahaya tidak tertahan oleh jeda Waspada.
                                </p>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- Kolom kanan: pratinjau pesan --}}
                <div class="lg:col-span-2">
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="preview-heading">
                        <div class="flex items-center justify-between px-5 pt-5">
                            <h3 id="preview-heading" class="text-sm font-semibold text-gray-900">Pratinjau pesan</h3>
                            <svg class="h-4 w-4 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                            </svg>
                        </div>

                        <div class="px-5 pb-5 pt-3">
                            <p class="text-[10px] font-medium uppercase tracking-wider text-gray-400">Telegram · Contoh pesan</p>

                            <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <p class="text-xs text-gray-500">nafas. · Pemantauan CO</p>

                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-status-bahaya">
                                    <span class="h-1.5 w-1.5 rounded-full bg-status-bahaya" aria-hidden="true"></span>
                                    Bahaya
                                </p>
                                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $samplePpm }} ppm</p>

                                <div class="mt-3 space-y-0.5 text-xs text-gray-600">
                                    <p>{{ $device->location ?: 'Lokasi belum diisi' }}</p>
                                    <p>{{ $device->name }}</p>
                                    <p>{{ now('Asia/Jakarta')->translatedFormat('j M Y · H:i:s') }} WIB</p>
                                </div>

                                <p class="mt-3 border-t border-gray-200 pt-3 text-xs leading-relaxed text-status-bahaya">
                                    Segera menuju udara segar. Tinggalkan area dan hubungi bantuan darurat bila perlu.
                                </p>
                            </div>

                            <p class="mt-3 text-[11px] text-gray-400">Contoh visual · tidak dikirim</p>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    @endif
</x-app-layout>