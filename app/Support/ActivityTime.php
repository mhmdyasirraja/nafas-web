<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ActivityTime
{
    private const TZ = 'Asia/Jakarta';

    /** Hari ini "10:24", kemarin "Kemarin", selebihnya "3 Des". Perbandingan hari dalam WIB, bukan UTC. */
    public static function label(CarbonInterface $at, ?CarbonInterface $now = null): string
    {
        $at = $at->copy()->timezone(self::TZ);
        $now = ($now ?? CarbonImmutable::now())->copy()->timezone(self::TZ);

        return match (true) {
            $at->isSameDay($now) => $at->format('H:i'),
            $at->isSameDay($now->copy()->subDay()) => 'Kemarin',
            default => $at->locale('id')->translatedFormat('j M'),
        };
    }
}