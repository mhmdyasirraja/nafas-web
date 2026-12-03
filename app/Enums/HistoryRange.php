<?php

namespace App\Enums;

enum HistoryRange: string
{
    case OneHour = '1h';
    case TwentyFourHours = '24h';
    case SevenDays = '7d';

    /** Lebar jendela waktu ke belakang dari "sekarang", dalam detik. */
    public function windowSeconds(): int
    {
        return match ($this) {
            self::OneHour => 3600,
            self::TwentyFourHours => 86400,
            self::SevenDays => 604800,
        };
    }

    /** Lebar satu bucket agregasi, dalam detik. */
    public function bucketSeconds(): int
    {
        return match ($this) {
            self::OneHour => 60,           // 60 titik
            self::TwentyFourHours => 300,  // 288 titik
            self::SevenDays => 1800,       // 336 titik
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::OneHour => '1 jam',
            self::TwentyFourHours => '24 jam',
            self::SevenDays => '7 hari',
        };
    }
}