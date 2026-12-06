@props(['device', 'reading', 'status', 'gaugeFraction'])

<section {{ $attributes->class(['rounded-2xl border border-gray-200 bg-white p-6']) }} aria-labelledby="co-now-title">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="co-now-title" class="text-sm font-medium text-gray-900">Karbon monoksida saat ini</h2>
        @if ($device->isOnline())
            <span class="rounded-full bg-status-aman/10 px-2.5 py-1 text-xs font-medium text-status-aman">Langsung dari
                perangkat</span>
        @else
            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">Pembacaan terakhir ·
                perangkat offline</span>
        @endif
    </div>

    <div class="mt-6 flex flex-col items-center gap-8 sm:flex-row">
        <x-co-gauge :ppm="$status->showsReading ? $reading?->co_ppm : null" :fraction="$gaugeFraction"
            :ring-class="$status->tone()['ring']" :label="$status->label" :empty-label="$status->gaugeEmptyLabel" />

        <div class="text-center sm:text-left">
            <h3 class="text-lg font-medium text-gray-900">{{ $status->headline }}</h3>
            <p class="mt-2 text-sm text-gray-600">{{ $status->description }}</p>
            @if ($device->isOnline())
                <p class="mt-4 text-sm text-gray-500">Buzzer: {{ $status->buzzerLabel() }}</p>
            @endif
        </div>
    </div>

    <div
        class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-4 text-xs text-gray-500">
        {{-- Kosong dan tersembunyi sampai dashboard-live.js memastikan pembaruan berhasil. --}}
        <span data-poll-note class="hidden"></span>
        <span>Terakhir
            {{ $reading ? $reading->recorded_at->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB' : '—' }}</span>
    </div>
</section>