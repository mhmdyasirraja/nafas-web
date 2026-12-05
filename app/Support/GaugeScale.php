<?php

namespace App\Support;

final class GaugeScale
{

    public static function fraction(?float $ppm, int $dangerPpm): float
    {
        if ($ppm === null || $ppm <= 0 || $dangerPpm <= 0) {
            return 0.0;
        }

        return min($ppm / ($dangerPpm * 2), 1.0);
    }
}