<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Enums\SensorStatus;
use App\Models\Device;
use App\Support\DeviceSimulator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceSimulatorTest extends TestCase
{
    use RefreshDatabase;

    private function device(): Device
    {
        return Device::factory()->create([
            'warning_ppm' => 18, 'danger_ppm' => 35, 'sensor_status' => 'ok',
            'last_seen_at' => null, 'telegram_chat_id' => null,
        ]);
    }

    public function test_send_writes_a_reading_and_marks_the_device_online(): void
    {
        $device = $this->device();

        $reading = app(DeviceSimulator::class)->send($device, 12);

        $this->assertEquals(12, $reading->co_ppm);
        $this->assertTrue($device->fresh()->isOnline());
    }

    public function test_level_follows_the_device_thresholds(): void
    {
        $device = $this->device();
        $simulator = app(DeviceSimulator::class);

        $this->assertSame(AlertLevel::Aman, $simulator->send($device, 12)->status_level);
        $this->assertSame(AlertLevel::Waspada, $simulator->send($device, 25)->status_level);
        $this->assertSame(AlertLevel::Bahaya, $simulator->send($device, 50)->status_level);
    }

    public function test_sensor_error_reading_stores_no_ppm_or_level(): void
    {
        $device = $this->device();

        $reading = app(DeviceSimulator::class)->send($device, 0, SensorStatus::Error);

        $this->assertNull($reading->co_ppm);
        $this->assertNull($reading->status_level);
    }
}