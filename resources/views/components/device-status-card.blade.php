@props(['device', 'status', 'online'])
@use('App\Enums\SensorStatus')

@php
    // Class ditulis utuh (T14).
    $sensor = $device->sensor_status;
    $sensorClass = match ($sensor) {
        SensorStatus::WarmingUp => 'text-status-waspada',
        SensorStatus::Error => 'text-status-bahaya',
        default => 'text-gray-900',
    };

    // Buzzer dan LED hanya diturunkan dari level; saat offline nilainya sudah kedaluwarsa.
    $buzzerText = $online ? $status->buzzerLabel() : 'Tidak diketahui';
    $buzzerClass = !$online ? 'text-gray-500' : ($status->buzzerLabel() === 'Berbunyi' ? 'text-status-bahaya' : 'text-gray-900');
    $ledText = $online ? $status->ledLabel() : 'Tidak diketahui';
    $ledClass = ($online && $status->level !== null) ? $status->tone()['text'] : 'text-gray-500';
@endphp

<section {{ $attributes->class(['rounded-2xl border border-gray-200 bg-white p-6']) }}
    aria-labelledby="device-status-title">
    <h2 id="device-status-title" class="text-sm font-medium text-gray-900">Status perangkat</h2>

    <div class="mt-4">
        <p class="font-medium text-gray-900">{{ $device->name }}</p>
        @if ($device->location)
            <p class="text-sm text-gray-500">{{ $device->location }}</p>
        @endif
    </div>

    <dl class="mt-5 space-y-3 text-sm">
        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500">Koneksi Wi-Fi</dt>
            <dd class="font-medium {{ $online ? 'text-status-aman' : 'text-gray-500' }}">
                {{ $online ? 'Terhubung' : 'Terputus' }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500">Sensor</dt>
            <dd class="font-medium {{ $sensorClass }}">{{ $sensor?->label() ?? 'Belum ada data' }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500">Buzzer</dt>
            <dd class="font-medium {{ $buzzerClass }}">{{ $buzzerText }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500">LED indikator</dt>
            <dd class="font-medium {{ $ledClass }}">{{ $ledText }}</dd>
        </div>
    </dl>

    <p class="mt-5 border-t border-gray-100 pt-4 text-xs text-gray-500">
        @if ($device->last_seen_at)
            Terakhir terlihat {{ $device->last_seen_at->locale('id')->diffForHumans() }}
        @else
            Perangkat belum pernah terhubung
        @endif
    </p>
</section>