<x-app-layout title="Dashboard">
    @if ($devices->isEmpty())
        <div class="mx-auto max-w-xl rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
            <h1 class="text-xl font-semibold text-gray-900">Belum ada perangkat</h1>
            <p class="mt-2 text-sm text-gray-500">
                Daftarkan perangkat nafas. pertama Anda untuk mulai memantau kadar CO.
            </p>
            <a href="{{ route('devices.index') }}"
                class="mt-6 inline-flex rounded-lg bg-sidebar px-4 py-2 text-sm font-medium text-white hover:opacity-90">
                Tambah perangkat
            </a>
        </div>
    @else
        <div class="mx-auto max-w-6xl space-y-6" data-dashboard-live
            data-live-url="{{ route('dashboard.data', ['device' => $device->id]) }}" data-poll-seconds="{{ $pollSeconds }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Ringkasan pemantauan</h1>
                    <p class="mt-1 text-sm text-gray-500">Satu mobil, satu pandangan untuk udara kabin yang lebih terpantau.
                    </p>
                </div>

                {{-- Form GET + auto-submit; <noscript> sebagai cadangan (T28). Rentang grafik ikut terbawa. --}}
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <input type="hidden" name="range" value="{{ $range->value }}">
                        <label for="device" class="sr-only">Pilih perangkat</label>
                        <select id="device" name="device" x-on:change="$el.form.submit()"
                            class="rounded-lg border-gray-200 bg-white text-sm text-gray-700 shadow-sm focus:border-sidebar focus:ring-sidebar">
                            @foreach ($devices as $item)
                                <option value="{{ $item->id }}" @selected($item->id === $device->id)>
                                    {{ $item->name }}@if ($item->location) · {{ $item->location }}@endif
                                </option>
                            @endforeach
                        </select>
                        <noscript>
                            <button type="submit"
                                class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">Tampilkan</button>
                        </noscript>
                    </form>
            </div>

            <x-status-banner :status="$status" data-live="banner" />

            {{-- Baris 1: gauge + status perangkat. Baris 2: riwayat + aktivitas. --}}
            <div class="grid gap-6 lg:grid-cols-3">
                <x-co-now-card :device="$device" :reading="$reading" :status="$status" :gauge-fraction="$gaugeFraction"
                    data-live="co-now" class="lg:col-span-2" />
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="co-now-title" class="text-sm font-medium text-gray-900">Karbon monoksida saat ini</h2>
                    @if ($device->isOnline())
                        <span class="rounded-full bg-status-aman/10 px-2.5 py-1 text-xs font-medium text-status-aman">Langsung
                            dari perangkat</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">Pembacaan
                            terakhir · perangkat offline</span>
                    @endif
                </div>

                <div class="mt-6 flex flex-col items-center gap-8 sm:flex-row">
                    <x-co-gauge :ppm="$reading?->co_ppm" :fraction="$gaugeFraction" :ring-class="$status->tone()['ring']"
                        :label="$status->label" />

                    <div class="text-center sm:text-left">
                        <h3 class="text-lg font-medium text-gray-900">{{ $status->headline }}</h3>
                        <p class="mt-2 text-sm text-gray-600">{{ $status->description }}</p>
                        @if ($device->isOnline())
                            <p class="mt-4 text-sm text-gray-500">Buzzer: {{ $status->buzzerLabel() }}</p>
                        @endif
                    </div>
                </div>

                <div class="mt-6 border-t border-gray-100 pt-4 text-xs text-gray-500">
                    Terakhir
                    {{ $reading ? $reading->recorded_at->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB' : '—' }}
                </div>
                </section>

                <x-device-status-card :device="$device" :status="$status" :online="$device->isOnline()"
                    data-live="device" />

                <x-mini-history-chart :device="$device" :range="$range" class="lg:col-span-2" />

                <x-activity-feed :events="$events" :telegram-connected="$telegramConnected"
                    :cooldown-minutes="$cooldownMinutes" data-live="activity" />
            </div>
        </div>
    @endif
</x-app-layout>