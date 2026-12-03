<?php

namespace App\Enums;

enum AlertLevel: string
{
    case Aman = 'aman';
    case Waspada = 'waspada';
    case Bahaya = 'bahaya';

    // Batas mengikuti UT-06: 17 = Aman, 18 = Waspada, 35 = Waspada, 36 = Bahaya
    public static function fromPpm(float $ppm, int $warning, int $danger): self
    {
        return match (true) {
            $ppm > $danger => self::Bahaya,
            $ppm >= $warning => self::Waspada,
            default => self::Aman,
        };
    }

    /** Bobot keparahan untuk membandingkan status (dipakai agregasi per bucket). */
    public function severity(): int
    {
        return match ($this) {
            self::Aman => 1,
            self::Waspada => 2,
            self::Bahaya => 3,
        };
    }

    public static function fromSeverity(int $severity): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->severity() === $severity) {
                return $case;
            }
        }

        return null; // 0 = bucket tanpa status valid (sensor error)
    }
}