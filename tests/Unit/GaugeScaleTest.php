<?php

namespace Tests\Unit;

use App\Support\GaugeScale;
use PHPUnit\Framework\TestCase;

class GaugeScaleTest extends TestCase
{
    public function test_no_reading_or_zero_is_empty(): void
    {
        $this->assertSame(0.0, GaugeScale::fraction(null, 35));
        $this->assertSame(0.0, GaugeScale::fraction(0, 35));
    }

    public function test_danger_threshold_is_half_way(): void
    {
        $this->assertSame(0.5, GaugeScale::fraction(35, 35));
    }

    public function test_value_is_capped_at_full(): void
    {
        $this->assertSame(1.0, GaugeScale::fraction(70, 35));
        $this->assertSame(1.0, GaugeScale::fraction(500, 35));
    }

    public function test_invalid_threshold_does_not_divide_by_zero(): void
    {
        $this->assertSame(0.0, GaugeScale::fraction(20, 0));
    }

    
}