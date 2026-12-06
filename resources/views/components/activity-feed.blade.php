@props(['events', 'telegramConnected' => false, 'cooldownMinutes' => 5])
@use('App\Enums\AlertLevel')
@use('App\Support\ActivityTime')
@use('App\Support\Ppm')

<section {{ $attributes->class(['rounded-2xl border border-gray-200 bg-white p-6']) }} aria-labelledby="activity-title">
    <h2 id="activity-title" class="text-sm font-medium text-gray-900">Aktivitas terbaru</h2>

    @if ($events->isEmpty())
        <p class="mt-4 text-sm text-gray-500">Belum ada aktivitas.</p>
    @else
        <ul class="mt-4 space-y-4">
            @foreach ($events as $event)
                @php
                    // Class ditulis utuh (T14). Event tanpa level (mis. "terhubung") = abu-abu.
                    $dot = match ($event->level) {
                        AlertLevel::Aman => 'bg-status-aman',
                        AlertLevel::Waspada => 'bg-status-waspada',
                        AlertLevel::Bahaya => 'bg-status-bahaya',
                        default => 'bg-gray-400',
                    };
                @endphp
                <li class="flex items-start gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900">{{ $event->message ?? 'Aktivitas perangkat' }}</p>
                        @if ($event->co_ppm !== null)
                            <p class="text-xs text-gray-500">{{ Ppm::format($event->co_ppm) }} ppm</p>
                        @endif
                    </div>
                    <time datetime="{{ $event->occurred_at->toIso8601String() }}"
                          class="shrink-0 text-xs text-gray-500">{{ ActivityTime::label($event->occurred_at) }}</time>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-5 border-t border-gray-100 pt-4 text-xs text-gray-500">
        <p class="font-medium {{ $telegramConnected ? 'text-status-aman' : 'text-gray-600' }}">
            Telegram: {{ $telegramConnected ? 'terhubung' : 'belum terhubung' }}
        </p>
        @unless ($telegramConnected)
            <a href="{{ route('devices.index') }}" class="mt-1 inline-block text-sidebar underline">Atur di halaman Perangkat</a>
        @endunless
        <p class="mt-1">Jeda minimum {{ $cooldownMinutes }} menit untuk status yang sama. Perubahan ke Bahaya tetap memicu pesan.</p>
    </div>
</section>