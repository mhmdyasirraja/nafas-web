<?php

namespace Tests\Unit;

use App\Support\ActivityTime;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ActivityTimeTest extends TestCase
{
    private function utc(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'UTC');
    }

    public function test_today_shows_wib_clock(): void
    {
        // 12:00 WIB, kejadian 10:24 WIB
        $this->assertSame('10:24', ActivityTime::label($this->utc('2026-12-05 03:24:00'), $this->utc('2026-12-05 05:00:00')));
    }

    public function test_yesterday_label(): void
    {
        $this->assertSame('Kemarin', ActivityTime::label($this->utc('2026-12-04 03:00:00'), $this->utc('2026-12-05 05:00:00')));
    }

    public function test_older_shows_short_date(): void
    {
        $this->assertSame('1 Des', ActivityTime::label($this->utc('2026-12-01 03:00:00'), $this->utc('2026-12-05 05:00:00')));
    }

    public function test_day_boundary_uses_wib_not_utc(): void
    {
        // 17:30 UTC tanggal 4 = 00:30 WIB tanggal 5, jadi masih "hari ini" bagi pengguna di WIB
        $this->assertSame('00:30', ActivityTime::label($this->utc('2026-12-04 17:30:00'), $this->utc('2026-12-05 05:00:00')));
    }
}