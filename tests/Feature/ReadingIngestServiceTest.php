<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Enums\SensorStatus;
use App\Models\AlertNotification;
use App\Models\Device;
use App\Models\SensorReading;
use App\Services\AlertDispatcher;
use App\Services\ReadingIngestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ReadingIngestServiceTest extends TestCase
{
    use RefreshDatabase;

    private function device(array $attributes = []): Device
    {
        return Device::factory()->create(array_merge([
            'warning_ppm' => 18, 'danger_ppm' => 35, 'sensor_status' => 'ok', 'last_seen_at' => null,
            'telegram_chat_id' => null, 'notify_on_warning' => true, 'notify_on_danger' => true,
        ], $attributes));
    }

    private function ingest(Device $device, ?float $ppm, ?AlertLevel $level, SensorStatus $sensor = SensorStatus::Ok): SensorReading
    {
        return app(ReadingIngestService::class)->ingest($device, $ppm, $level, $sensor);
    }

    private function enableTelegram(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET', 'nafas.alert_cooldown_seconds' => 300]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
    }

    public function test_a_valid_reading_is_stored_and_the_device_goes_online(): void
    {
        $device = $this->device();

        $reading = $this->ingest($device, 12.5, AlertLevel::Aman);

        $this->assertEquals(12.5, $reading->co_ppm);
        $this->assertSame(AlertLevel::Aman, $reading->status_level);
        $this->assertTrue($device->fresh()->isOnline());
    }

    public function test_an_invalid_sensor_stores_no_ppm_or_level(): void
    {
        $device = $this->device();

        foreach ([SensorStatus::Error, SensorStatus::WarmingUp] as $sensor) {
            $reading = $this->ingest($device, 50, AlertLevel::Bahaya, $sensor);

            $this->assertNull($reading->co_ppm);
            $this->assertNull($reading->status_level);
        }

        $this->assertSame(SensorStatus::WarmingUp, $device->fresh()->sensor_status);
    }

    public function test_connected_event_is_created_once_when_the_device_comes_online(): void
    {
        $device = $this->device();

        $this->ingest($device, 12, AlertLevel::Aman);
        $this->ingest($device, 12, AlertLevel::Aman);

        $this->assertSame(1, $device->events()->where('type', 'connected')->count());
    }

    public function test_status_event_only_follows_valid_level_changes(): void
    {
        $device = $this->device();

        $this->ingest($device, 12, AlertLevel::Aman);
        $this->ingest($device, 12, AlertLevel::Aman);
        $this->assertSame(0, $device->events()->where('type', 'status_changed')->count());

        $this->ingest($device, 25, AlertLevel::Waspada);
        $this->assertSame(1, $device->events()->where('type', 'status_changed')->count());

        // Sensor error di tengah, lalu kembali ke Waspada: levelnya sama dengan yang valid terakhir, bukan perubahan.
        $this->ingest($device, null, null, SensorStatus::Error);
        $this->ingest($device, 26, AlertLevel::Waspada);
        $this->assertSame(1, $device->events()->where('type', 'status_changed')->count());
    }

    public function test_a_sensor_status_change_creates_an_event(): void
    {
        $device = $this->device();

        $this->ingest($device, 12, AlertLevel::Aman);
        $this->ingest($device, null, null, SensorStatus::Error);

        $this->assertSame(1, $device->events()->where('type', 'sensor_status_changed')->count());
    }

    public function test_waspada_and_bahaya_trigger_telegram(): void
    {
        $this->enableTelegram();
        $device = $this->device(['telegram_chat_id' => '-1001234567']);

        $this->ingest($device, 25, AlertLevel::Waspada);
        $this->ingest($device, 85, AlertLevel::Bahaya);

        $this->assertSame(2, AlertNotification::where('status', 'sent')->count());
        Http::assertSent(fn ($request) => str_contains($request['text'], 'nafas. · Bahaya') && str_contains($request['text'], '85 ppm'));
    }

    public function test_aman_and_invalid_sensor_never_trigger_telegram(): void
    {
        $this->enableTelegram();
        $device = $this->device(['telegram_chat_id' => '-1001234567']);

        $this->ingest($device, 12, AlertLevel::Aman);
        $this->ingest($device, 85, AlertLevel::Bahaya, SensorStatus::Error); // level dari sensor rusak tidak dipercaya

        Http::assertNothingSent();
    }

    public function test_a_failing_alert_dispatch_does_not_lose_the_reading(): void
    {
        $this->mock(AlertDispatcher::class, function ($mock) {
            $mock->shouldReceive('handle')->once()->andThrow(new RuntimeException('boom'));
        });
        $device = $this->device();

        $reading = $this->ingest($device, 85, AlertLevel::Bahaya);

        $this->assertNotNull($reading->id);
        $this->assertSame(1, $device->readings()->count());
    }

    public function test_a_long_lived_device_instance_sees_a_chat_id_added_later(): void
    {
        $this->enableTelegram();
        $device = $this->device();

        $this->ingest($device, 85, AlertLevel::Bahaya); // belum ada chat ID: tidak mengirim
        Http::assertNothingSent();

        Device::find($device->id)->update(['telegram_chat_id' => '-1001234567']); // diisi dari tempat lain
        $this->travel(10)->minutes();

        $this->ingest($device, 85, AlertLevel::Bahaya); // instance lama, harus terbaca

        Http::assertSentCount(1);
    }

        public function test_adc_and_firmware_version_are_stored(): void
    {
        $device = $this->device();

        $reading = app(ReadingIngestService::class)->ingest($device, 12.5, AlertLevel::Aman, SensorStatus::Ok, null, 450, '1.2.0');

        $this->assertSame(450, $reading->adc_value);
        $this->assertSame('1.2.0', $device->fresh()->firmware_version);
    }

    public function test_firmware_version_is_kept_when_a_reading_does_not_report_one(): void
    {
        $device = $this->device(['firmware_version' => '1.0.0']);

        $this->ingest($device, 12, AlertLevel::Aman);

        $this->assertSame('1.0.0', $device->fresh()->firmware_version);
    }
}