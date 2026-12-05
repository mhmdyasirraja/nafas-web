<?php

namespace App\Support;

final class Ppm
{
    /** 12.0 -> "12", 12.5 -> "12,5", null -> "—" (koma desimal Indonesia). */
    public static function format(?float $ppm): string
    {
        if ($ppm === null) {
            return '—';
        }

        return rtrim(rtrim(number_format($ppm, 1, ',', '.'), '0'), ',');
    }
}