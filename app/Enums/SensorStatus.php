<?php

namespace App\Enums;

enum SensorStatus: string
{
    case Ok = 'ok';
    case WarmingUp = 'warming_up';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'Normal',
            self::WarmingUp => 'Memanaskan',
            self::Error => 'Bermasalah',
        };
    }
}