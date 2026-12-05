<?php

namespace Tests\Unit;

use App\Enums\SensorStatus;
use PHPUnit\Framework\TestCase;

class SensorStatusTest extends TestCase
{
    public function test_every_case_has_a_distinct_label(): void
    {
        $labels = array_map(fn (SensorStatus $s) => $s->label(), SensorStatus::cases());

        $this->assertSame(['Normal', 'Memanaskan', 'Bermasalah'], $labels);
        $this->assertCount(count($labels), array_unique($labels));
    }
}