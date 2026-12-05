<?php

namespace Tests\Unit;

use App\Enums\AlertLevel;
use App\Support\DashboardStatus;
use PHPUnit\Framework\TestCase;

class DashboardStatusTest extends TestCase
{
    public function test_each_level_has_its_own_banner_and_headline(): void
    {
        $aman = DashboardStatus::for(AlertLevel::Aman);
        $waspada = DashboardStatus::for(AlertLevel::Waspada);
        $bahaya = DashboardStatus::for(AlertLevel::Bahaya);

        $this->assertSame('Aman', $aman->label);
        $this->assertSame('Waspada', $waspada->label);
        $this->assertSame('Bahaya', $bahaya->label);

        $this->assertCount(3, array_unique([$aman->headline, $waspada->headline, $bahaya->headline]));
        $this->assertCount(3, array_unique([$aman->bannerTitle, $waspada->bannerTitle, $bahaya->bannerTitle]));
    }

    public function test_null_level_is_not_presented_as_safe(): void
    {
        $status = DashboardStatus::for(null);

        $this->assertNull($status->level);
        $this->assertSame('Belum ada data', $status->label);
        $this->assertNotSame('Aman', $status->label);
    }

    public function test_led_and_buzzer_follow_level(): void
    {
        $this->assertSame('Hijau · menyala', DashboardStatus::for(AlertLevel::Aman)->ledLabel());
        $this->assertSame('Kuning · menyala', DashboardStatus::for(AlertLevel::Waspada)->ledLabel());
        $this->assertSame('Merah · menyala', DashboardStatus::for(AlertLevel::Bahaya)->ledLabel());

        $this->assertSame('Tidak berbunyi', DashboardStatus::for(AlertLevel::Waspada)->buzzerLabel());
        $this->assertSame('Berbunyi', DashboardStatus::for(AlertLevel::Bahaya)->buzzerLabel());
    }

    public function test_tone_classes_are_distinct_and_use_status_tokens(): void
    {
        $this->assertStringContainsString('status-aman', DashboardStatus::for(AlertLevel::Aman)->tone()['banner']);
        $this->assertStringContainsString('status-waspada', DashboardStatus::for(AlertLevel::Waspada)->tone()['ring']);
        $this->assertStringContainsString('status-bahaya', DashboardStatus::for(AlertLevel::Bahaya)->tone()['text']);
        $this->assertStringNotContainsString('status-', DashboardStatus::for(null)->tone()['banner']);
    }
}