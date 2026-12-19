<?php

namespace Tests\Unit;

use App\Enums\AlertLevel;
use PHPUnit\Framework\TestCase;

class AlertLevelSeverityTest extends TestCase
{
    public function test_more_severe_than_picks_the_worse_level_in_both_directions(): void
    {
        $this->assertSame(AlertLevel::Bahaya, AlertLevel::Aman->moreSevereThan(AlertLevel::Bahaya));
        $this->assertSame(AlertLevel::Bahaya, AlertLevel::Bahaya->moreSevereThan(AlertLevel::Aman));
        $this->assertSame(AlertLevel::Waspada, AlertLevel::Aman->moreSevereThan(AlertLevel::Waspada));
        $this->assertSame(AlertLevel::Waspada, AlertLevel::Waspada->moreSevereThan(AlertLevel::Waspada));
    }
}