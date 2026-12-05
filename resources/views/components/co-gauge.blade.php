@props(['ppm' => null, 'fraction' => 0.0, 'ringClass' => 'stroke-gray-300', 'label' => ''])

@php
    // Busur 270° (celah di bawah). Panjang busur = 75% keliling lingkaran.
    $r = 52;
    $circ = 2 * M_PI * $r;
    $arc = $circ * 0.75;
    $fill = $arc * $fraction;

    // 12,0 -> 12 ; 12,5 -> 12,5 (koma desimal Indonesia)
    $text = $ppm === null ? '—' : rtrim(rtrim(number_format($ppm, 1, ',', '.'), '0'), ',');
@endphp

<div class="relative h-44 w-44 shrink-0" role="img"
     aria-label="{{ $ppm === null ? 'Belum ada pembacaan CO' : "Karbon monoksida {$text} ppm, status {$label}" }}">
    <svg viewBox="0 0 120 120" class="h-full w-full" aria-hidden="true">
        <circle cx="60" cy="60" r="{{ $r }}" fill="none" stroke-width="9" stroke-linecap="round"
                class="stroke-gray-200" transform="rotate(135 60 60)"
                stroke-dasharray="{{ round($arc, 2) }} {{ round($circ, 2) }}"/>
        @if ($fill > 0)
            <circle cx="60" cy="60" r="{{ $r }}" fill="none" stroke-width="9" stroke-linecap="round"
                    class="{{ $ringClass }}" transform="rotate(135 60 60)"
                    stroke-dasharray="{{ round($fill, 2) }} {{ round($circ, 2) }}"/>
        @endif
    </svg>

    <div class="absolute inset-0 flex flex-col items-center justify-center">
        <span class="text-4xl font-semibold tabular-nums text-gray-900">{{ $text }}</span>
        <span class="text-xs text-gray-500">ppm</span>
    </div>
</div>