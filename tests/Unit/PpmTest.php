<?php

namespace Tests\Unit;

use App\Support\Ppm;
use PHPUnit\Framework\TestCase;

class PpmTest extends TestCase
{
    public function test_formats_with_indonesian_decimal_comma(): void
    {
        $this->assertSame('12', Ppm::format(12.0));
        $this->assertSame('12,5', Ppm::format(12.5));
        $this->assertSame('128', Ppm::format(128.0));
        $this->assertSame('0', Ppm::format(0.0));
    }

    public function test_null_is_dash_not_zero(): void
    {
        $this->assertSame('—', Ppm::format(null));
    }
}