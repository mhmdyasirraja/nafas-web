@props(['device', 'range'])
@use('App\Enums\HistoryRange')

{{-- Kontrak dengan resources/js/history-chart.js: data-history-url, data-warning-ppm, data-danger-ppm,
     data-interval-seconds, <canvas>, [data-chart-message], [data-selected-time], [data-selected-value],
     [data-chart-note]. Jangan hapus satu pun, JS akan error. --}}
<section {{ $attributes->class(['rounded-2xl border border-gray-200 bg-white p-6']) }}
         aria-labelledby="mini-chart-title"
         data-history-url="{{ route('history.data', ['device' => $device->id, 'range' => $range->value]) }}"
         data-warning-ppm="{{ $device->warning_ppm }}"
         data-danger-ppm="{{ $device->danger_ppm }}"
         data-interval-seconds="{{ $device->send_interval_seconds }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="mini-chart-title" class="text-sm font-medium text-gray-900">Riwayat CO</h2>
        <a href="{{ route('history', ['device' => $device->id, 'range' => $range->value]) }}"
           class="text-xs font-medium text-sidebar hover:underline">Lihat riwayat →</a>
    </div>

    <nav class="mt-4 inline-flex rounded-lg bg-gray-100 p-0.5 text-xs" aria-label="Rentang waktu grafik">
        @foreach (HistoryRange::cases() as $option)
            <a href="{{ route('dashboard', ['device' => $device->id, 'range' => $option->value]) }}"
               @if ($option === $range) aria-current="true" @endif
               @class([
                   'rounded-md px-3 py-1.5 font-medium transition',
                   'bg-white text-gray-900 shadow-sm' => $option === $range,
                   'text-gray-600 hover:text-gray-900' => $option !== $range,
               ])>{{ $option->label() }}</a>
        @endforeach
    </nav>

    {{-- Tinggi tetap: Chart.js memakai maintainAspectRatio:false, jadi wadahnya yang menentukan ukuran. --}}
    <div class="relative mt-4 h-56">
        <p data-chart-message class="absolute inset-0 flex items-center justify-center text-sm text-gray-500">Memuat grafik…</p>
        <canvas class="hidden"></canvas>
    </div>

    <p class="mt-3 text-sm text-gray-700">
        <span data-selected-time class="text-gray-500"></span>
        <span data-selected-value class="ml-2 font-medium"></span>
    </p>
    <p data-chart-note class="mt-2 text-xs text-gray-500"></p>
</section>
