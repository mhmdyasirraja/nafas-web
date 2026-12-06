@props(['status'])
@use('App\Enums\AlertLevel')
@use('App\Enums\DashboardState')

{{-- Bahaya = role="alert" supaya pembaca layar langsung membacakannya; level lain "status". --}}
<div role="{{ $status->level === AlertLevel::Bahaya ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-xl border px-4 py-3', $status->tone()['banner']]) }}>
    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @if ($status->level === AlertLevel::Aman)
            <path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z" />
            <path d="M9 12l2 2 4-4" />
        @elseif ($status->level === AlertLevel::Waspada)
            <path d="M12 4l9 16H3L12 4z" />
            <path d="M12 10v4M12 17h.01" />
        @elseif ($status->level === AlertLevel::Bahaya)
            <path d="M12 3a6 6 0 00-6 6v4l-2 3h16l-2-3V9a6 6 0 00-6-6z" />
            <path d="M10 20a2 2 0 004 0" />
        @elseif ($status->state === DashboardState::SensorError)
            <path d="M12 4l9 16H3L12 4z" />
            <path d="M12 10v4M12 17h.01" />
        @else
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v4M12 16h.01" />
        @endif
    </svg>

    <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold">{{ $status->bannerTitle }}</p>
        <p class="mt-0.5 text-sm opacity-90">{{ $status->bannerMessage }}</p>
    </div>
    <span
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $status->tone()['badge'] }}">
        <span class="h-1.5 w-1.5 rounded-full {{ $status->tone()['dot'] }}" aria-hidden="true"></span>
        {{ $status->label }}
    </span>
</div>