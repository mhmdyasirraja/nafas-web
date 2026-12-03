@use('App\Enums\HistoryRange')

<x-app-layout title="Riwayat pembacaan">
    @if ($devices->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-white p-6 text-sm text-gray-600">
            <p>Belum ada perangkat terdaftar, jadi belum ada riwayat untuk ditampilkan.</p>
            <a href="{{ route('devices.index') }}" class="mt-3 inline-block font-medium text-gray-900 underline">
                Daftarkan perangkat
            </a>
        </div>
    @else
        @php
            $latest = $device->latestReading;
            $ppm = $latest?->co_ppm;
            $ppmText = $ppm === null ? '-' : rtrim(rtrim(number_format($ppm, 2, ',', ''), '0'), ',');
            $ppmColor = match ($latest?->status_level?->value) {
                'bahaya' => 'text-status-bahaya',
                'waspada' => 'text-status-waspada',
                'aman' => 'text-status-aman',
                default => 'text-gray-900',
            };
        @endphp

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500">Telusuri perubahan CO dan konteks setiap pembacaan.</p>
            <form method="GET" action="{{ route('history') }}" class="flex items-center gap-2">
                <input type="hidden" name="range" value="{{ $range->value }}">
                <label for="history-device" class="text-sm text-gray-600">Perangkat</label>
                <select id="history-device" name="device" x-data x-on:change="$el.form.submit()"
                    class="rounded-lg border-gray-300 text-sm">
                    @foreach ($devices as $option)
                        <option value="{{ $option->id }}" @selected($option->id === $device->id)>
                            {{ $option->name }}@if ($option->location) · {{ $option->location }}@endif
                        </option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="text-sm underline">Tampilkan</button></noscript>
            </form>
        </div>

        <div class="mb-6 grid gap-4 md:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-white p-4">
                <p class="text-xs text-gray-500">
                    {{ $device->isOnline() ? 'Pembacaan terkini' : 'Pembacaan terakhir (perangkat offline)' }}
                </p>
                @if ($latest)
                    <p class="mt-2 text-3xl font-semibold {{ $ppmColor }}">{{ $ppmText }} ppm</p>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                        <x-status-badge :level="$latest->status_level" />
                        <span>{{ $latest->recorded_at->locale('id')->timezone('Asia/Jakarta')->translatedFormat('j M Y, H:i:s') }} WIB</span>
                    </p>
                @else
                    <p class="mt-2 text-sm text-gray-500">Belum ada pembacaan.</p>
                @endif
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4">
                <p class="text-xs text-gray-500">Periode ditampilkan</p>
                <p class="mt-2 text-xl font-semibold text-gray-900">{{ $range->label() }} terakhir</p>
                <p class="mt-1 text-xs text-gray-500">
                    {{ $from->locale('id')->translatedFormat('j M Y H:i') }} – {{ $to->locale('id')->translatedFormat('j M Y H:i') }} WIB
                </p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4">
                <p class="text-xs text-gray-500">Sumber status &amp; ambang</p>
                <p class="mt-2 text-xl font-semibold text-gray-900">Konfigurasi perangkat</p>
                <p class="mt-1 text-xs text-gray-500">
                    {{ $device->name }}@if ($device->location) · {{ $device->location }}@endif
                    <br>Waspada {{ $device->warning_ppm }} ppm · Bahaya {{ $device->danger_ppm }} ppm
                </p>
            </div>
        </div>

                <section class="rounded-lg border border-gray-200 bg-white p-4"
            data-history-url="{{ route('history.data', ['device' => $device->id, 'range' => $range->value]) }}"
            data-warning-ppm="{{ $device->warning_ppm }}" data-danger-ppm="{{ $device->danger_ppm }}"
            data-interval-seconds="{{ $device->send_interval_seconds }}">
            <h2 class="text-sm font-medium text-gray-900">Grafik riwayat CO</h2>

            <nav aria-label="Rentang waktu" class="mt-3 flex gap-1">
                @foreach (HistoryRange::cases() as $option)
                    <a href="{{ route('history', ['device' => $device->id, 'range' => $option->value]) }}"
                        @if ($option === $range) aria-current="true" @endif
                        class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $option === $range ? 'bg-sidebar text-white' : 'border border-gray-200 text-gray-700 hover:bg-gray-100' }}">
                        {{ $option->label() }}
                    </a>
                @endforeach
            </nav>

            <div class="relative mt-4 h-72">
                <canvas class="hidden" role="img" aria-label="Grafik kadar CO terhadap waktu"></canvas>
                <p data-chart-message aria-live="polite"
                    class="absolute inset-0 flex items-center justify-center text-sm text-gray-500">
                    Memuat grafik…
                </p>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 text-sm"
                aria-live="polite">
                <p class="text-gray-500">Dipilih: <span data-selected-time>-</span></p>
                <p class="font-medium" data-selected-value>-</p>
            </div>
            <p class="mt-2 text-xs text-gray-500" data-chart-note>Klik atau ketuk grafik untuk memilih titik.</p>
        </section>  

        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <section class="rounded-lg border border-gray-200 bg-white p-4">
                <h2 class="text-sm font-medium text-gray-900">Memahami status &amp; ambang</h2>
                <dl class="mt-3 grid gap-3 text-xs sm:grid-cols-3">
                    <div>
                        <dt><span class="rounded-full bg-status-aman/10 px-2.5 py-1 font-medium text-status-aman">Aman</span></dt>
                        <dd class="mt-2 text-gray-500">Pemantauan normal</dd>
                    </div>
                    <div>
                        <dt><span class="rounded-full bg-status-waspada/10 px-2.5 py-1 font-medium text-status-waspada">Waspada</span></dt>
                        <dd class="mt-2 text-gray-500">Perlu perhatian</dd>
                    </div>
                    <div>
                        <dt><span class="rounded-full bg-status-bahaya/10 px-2.5 py-1 font-medium text-status-bahaya">Bahaya</span></dt>
                        <dd class="mt-2 text-gray-500">Segera ambil tindakan</dd>
                    </div>
                </dl>
                <p class="mt-4 text-xs text-gray-500">
                    Garis putus-putus pada grafik mengikuti ambang yang diatur untuk perangkat ini,
                    bukan batas keselamatan universal. Ambang dapat diubah di halaman Perangkat.
                </p>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-4">
                <h2 class="text-sm font-medium text-gray-900">Peristiwa pada periode ini</h2>
                <p class="mt-3 text-sm text-gray-500">Segera hadir....</p>
            </section>
        </div>
    @endif
</x-app-layout>