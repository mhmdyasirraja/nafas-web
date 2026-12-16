<?php

namespace Tests\Unit;

use App\Enums\AlertLevel;
use App\Support\DashboardStatus;
use PHPUnit\Framework\TestCase;
use App\Enums\DashboardState;
use App\Enums\SensorStatus;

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

        public function test_resolve_priority_is_fail_safe(): void
    {
        $level = AlertLevel::Aman;

        $this->assertSame(DashboardState::NoData, DashboardStatus::resolve(null, true, SensorStatus::Ok)->state);
        $this->assertSame(DashboardState::Offline, DashboardStatus::resolve($level, false, SensorStatus::Ok)->state);
        $this->assertSame(DashboardState::Offline, DashboardStatus::resolve($level, false, SensorStatus::Error)->state);
        $this->assertSame(DashboardState::SensorError, DashboardStatus::resolve($level, true, SensorStatus::Error)->state);
        $this->assertSame(DashboardState::WarmingUp, DashboardStatus::resolve($level, true, SensorStatus::WarmingUp)->state);
        $this->assertSame(DashboardState::Normal, DashboardStatus::resolve($level, true, SensorStatus::Ok)->state);
        $this->assertSame(DashboardState::Normal, DashboardStatus::resolve($level, true, null)->state);
    }

    public function test_only_normal_state_keeps_the_alert_level(): void
    {
        foreach ([[false, SensorStatus::Ok], [true, SensorStatus::Error], [true, SensorStatus::WarmingUp]] as [$online, $sensor]) {
            $this->assertNull(DashboardStatus::resolve(AlertLevel::Bahaya, $online, $sensor)->level);
        }

        $this->assertSame(AlertLevel::Bahaya, DashboardStatus::resolve(AlertLevel::Bahaya, true, SensorStatus::Ok)->level);
    }

    public function test_untrusted_states_hide_the_reading_and_last_danger_is_kept_in_text(): void
    {
        $this->assertFalse(DashboardStatus::resolve(AlertLevel::Aman, true, SensorStatus::Error)->showsReading);
        $this->assertFalse(DashboardStatus::resolve(AlertLevel::Aman, true, SensorStatus::WarmingUp)->showsReading);
        $this->assertTrue(DashboardStatus::resolve(AlertLevel::Aman, false, SensorStatus::Ok)->showsReading);

        $offline = DashboardStatus::resolve(AlertLevel::Bahaya, false, SensorStatus::Ok);
        $this->assertStringContainsString('Status terakhir sebelum terputus: Bahaya', $offline->description);
        $this->assertSame('Tidak diketahui', $offline->buzzerLabel());
    }

        public function test_a_reading_without_a_level_still_shows_the_sensor_state(): void
    {
        $this->assertSame(DashboardState::SensorError, DashboardStatus::resolve(null, true, SensorStatus::Error)->state);
        $this->assertSame(DashboardState::WarmingUp, DashboardStatus::resolve(null, true, SensorStatus::WarmingUp)->state);
        $this->assertSame(DashboardState::Offline, DashboardStatus::resolve(null, false, SensorStatus::Error)->state);
    }

    public function test_no_reading_at_all_is_no_data_even_when_online(): void
    {
        $this->assertSame(DashboardState::NoData, DashboardStatus::resolve(AlertLevel::Aman, true, SensorStatus::Ok, false)->state);
    }

    public function test_offline_after_an_invalid_reading_says_so(): void
    {
        $status = DashboardStatus::resolve(null, false, SensorStatus::Error);

        $this->assertStringContainsString('tidak valid', $status->description);
    }
}