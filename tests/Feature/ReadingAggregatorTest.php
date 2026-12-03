<?php

namespace Tests\Feature;

use App\Enums\HistoryRange;
use App\Models\Device;
use App\Models\SensorReading;
use App\Services\ReadingAggregator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingAggregatorTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = CarbonImmutable::parse('2026-11-29 12:00:00', 'UTC');
    }

    private function reading(Device $device, string $at, ?float $ppm, string $level = 'aman'): void
    {
        SensorReading::create([
            'device_id' => $device->id,
            'co_ppm' => $ppm,
            'status_level' => $ppm === null ? null : $level,
            'sensor_status' => $ppm === null ? 'error' : 'ok',
            'recorded_at' => CarbonImmutable::parse($at, 'UTC'),
        ]);
    }

    public function test_takes_max_ppm_per_bucket(): void
    {
        $device = Device::factory()->create();
        // 24 jam => bucket 300 dtk; ketiganya jatuh di bucket 11:00:00.
        $this->reading($device, '2026-11-29 11:00:10', 12.0);
        $this->reading($device, '2026-11-29 11:02:00', 40.5);
        $this->reading($device, '2026-11-29 11:04:59', 20.0);

        $result = (new ReadingAggregator)->aggregate($device, HistoryRange::TwentyFourHours, $this->now);

        $this->assertCount(1, $result);
        $this->assertSame('2026-11-29T11:00:00+00:00', $result[0]['t']);
        $this->assertSame(40.5, $result[0]['ppm']);
    }

    public function test_bucket_with_only_invalid_readings_is_null_not_zero(): void
    {
        $device = Device::factory()->create();
        $this->reading($device, '2026-11-29 11:00:10', null);
        $this->reading($device, '2026-11-29 11:01:10', null);

        $result = (new ReadingAggregator)->aggregate($device, HistoryRange::TwentyFourHours, $this->now);

        $this->assertCount(1, $result);
        $this->assertNull($result[0]['ppm']);
        $this->assertNull($result[0]['level']);
    }

    public function test_excludes_other_devices_and_readings_outside_window(): void
    {
        $device = Device::factory()->create();
        $other = Device::factory()->create();

        $this->reading($device, '2026-11-29 11:30:00', 10.0);   // di dalam jendela 1 jam
        $this->reading($device, '2026-11-29 10:30:00', 99.0);   // di luar jendela 1 jam
        $this->reading($other, '2026-11-29 11:30:00', 77.0);    // perangkat lain

        $result = (new ReadingAggregator)->aggregate($device, HistoryRange::OneHour, $this->now);

        $this->assertCount(1, $result);
        $this->assertSame(10.0, $result[0]['ppm']);
    }

    public function test_buckets_are_sorted_ascending(): void
    {
        $device = Device::factory()->create();
        $this->reading($device, '2026-11-29 11:30:00', 5.0);
        $this->reading($device, '2026-11-29 09:00:00', 8.0);
        $this->reading($device, '2026-11-29 10:15:00', 6.0);

        $result = (new ReadingAggregator)->aggregate($device, HistoryRange::TwentyFourHours, $this->now);

        $times = array_column($result, 't');
        $sorted = $times;
        sort($sorted);
        $this->assertSame($sorted, $times);
        $this->assertCount(3, $result);
    }

    public function test_bucket_level_is_most_severe_not_alphabetical_max(): void
    {
        $device = Device::factory()->create();
        // Jebakan: 'waspada' > 'bahaya' secara abjad, padahal Bahaya lebih parah.
        $this->reading($device, '2026-11-29 11:00:10', 20.0, 'waspada');
        $this->reading($device, '2026-11-29 11:01:10', 80.0, 'bahaya');
        $this->reading($device, '2026-11-29 11:02:10', 10.0, 'aman');

        $result = (new ReadingAggregator)->aggregate($device, HistoryRange::TwentyFourHours, $this->now);

        $this->assertCount(1, $result);
        $this->assertSame('bahaya', $result[0]['level']);
    }
}