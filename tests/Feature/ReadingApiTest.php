<?php

namespace Tests\Feature;

use App\Models\AlertNotification;
use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;



class ReadingApiTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Device, 1: string} */
    private function deviceWithToken(array $attributes = []): array
    {
        [$plain, $hash] = Device::generateToken();

        return [Device::factory()->create(array_merge(['token_hash' => $hash], $attributes)), $plain];
    }

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('ip:127.0.0.1');
    }

    private function payload(Device $device, array $override = []): array
    {
        return array_merge([
            'kode_perangkat' => $device->device_code,
            'nilai_adc' => 450,
            'kadar_co_ppm' => 12.5,
            'status_level' => 'aman',
            'sensor_status' => 'ok',
        ], $override);
    }

    public function test_a_valid_reading_is_stored_and_acknowledged(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $response = $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device))
            ->assertCreated()
            ->assertJsonStructure(['server_time', 'config' => ['config_version', 'warning_ppm', 'danger_ppm', 'send_interval_seconds', 'buzzer_max_seconds']]);

        $this->assertNotEmpty($response->json('server_time'));

        $reading = $device->readings()->first();
        $this->assertSame(450, $reading->adc_value);
        $this->assertEquals(12.5, $reading->co_ppm);
        $this->assertSame('aman', $reading->status_level->value);
        $this->assertTrue($device->fresh()->isOnline());
    }

    public function test_config_is_omitted_when_the_device_already_has_the_current_version(): void
    {
        [$device, $token] = $this->deviceWithToken();
        $current = $device->fresh()->config_version;

        $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device, ['config_version' => $current]))
            ->assertCreated()
            ->assertJsonMissingPath('config');
    }

    public function test_config_is_included_when_the_version_differs(): void
    {
        [$device, $token] = $this->deviceWithToken(['warning_ppm' => 20, 'danger_ppm' => 40]);

        $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device, ['config_version' => 0]))
            ->assertCreated()
            ->assertJsonPath('config.warning_ppm', 20)
            ->assertJsonPath('config.danger_ppm', 40);
    }

    public function test_requests_without_a_valid_token_store_nothing(): void
    {
        [$device] = $this->deviceWithToken();

        $this->postJson('/api/v1/readings', $this->payload($device))->assertUnauthorized();
        $this->withToken('salah')->postJson('/api/v1/readings', $this->payload($device))->assertUnauthorized();

        $this->assertSame(0, $device->readings()->count());
    }

    public function test_the_code_must_belong_to_the_token(): void
    {
        [$a, $tokenA] = $this->deviceWithToken();
        [$b] = $this->deviceWithToken();

        $this->withToken($tokenA)->postJson('/api/v1/readings', $this->payload($b))
            ->assertStatus(422)
            ->assertJsonValidationErrors('kode_perangkat');

        $this->assertSame(0, $a->readings()->count());
        $this->assertSame(0, $b->readings()->count());
    }

    public function test_measurements_are_required_while_the_sensor_is_ok(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->withToken($token)->postJson('/api/v1/readings', [
            'kode_perangkat' => $device->device_code,
            'sensor_status' => 'ok',
        ])->assertStatus(422)->assertJsonValidationErrors(['nilai_adc', 'kadar_co_ppm', 'status_level']);
    }

    public function test_out_of_range_and_unknown_values_are_rejected(): void
    {
        [$device, $token] = $this->deviceWithToken();

        foreach ([
            ['nilai_adc' => 5000],
            ['nilai_adc' => -1],
            ['kadar_co_ppm' => -1],
            ['kadar_co_ppm' => 9999],
            ['status_level' => 'kritis'],
            ['sensor_status' => 'rusak'],
            ['firmware_version' => str_repeat('x', 21)],
        ] as $bad) {
            $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device, $bad))
                ->assertStatus(422);
        }

        $this->assertSame(0, $device->readings()->count());
    }

    public function test_an_invalid_sensor_may_omit_the_measurements_and_stores_none(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->withToken($token)->postJson('/api/v1/readings', [
            'kode_perangkat' => $device->device_code,
            'sensor_status' => 'error',
        ])->assertCreated();

        $reading = $device->readings()->first();
        $this->assertNull($reading->co_ppm);
        $this->assertNull($reading->status_level);
        $this->assertSame('error', $device->fresh()->sensor_status->value);
    }

    public function test_the_level_reported_by_the_device_is_trusted(): void
    {
        Http::fake();
        [$device, $token] = $this->deviceWithToken(['danger_ppm' => 35]);

        // 50 ppm di atas ambang, tapi alat melaporkan aman: server menyimpan apa yang dilaporkan alat.
        $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device, ['kadar_co_ppm' => 50, 'status_level' => 'aman']))
            ->assertCreated();

        $this->assertSame('aman', $device->readings()->first()->status_level->value);
        Http::assertNothingSent();
    }

    public function test_a_bahaya_reading_triggers_telegram_through_the_api(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET', 'nafas.alert_cooldown_seconds' => 300]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        [$device, $token] = $this->deviceWithToken([
            'telegram_chat_id' => '-1001234567',
            'notify_on_warning' => true,
            'notify_on_danger' => true,
        ]);

        $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device, ['kadar_co_ppm' => 85, 'status_level' => 'bahaya']))
            ->assertCreated();

        $this->assertSame(1, AlertNotification::where('status', 'sent')->count());
        Http::assertSent(fn($request) => str_contains($request['text'], 'nafas. · Bahaya') && str_contains($request['text'], '85 ppm'));
    }

    public function test_validation_errors_are_json_even_without_an_accept_header(): void
    {
        [, $token] = $this->deviceWithToken();

        $response = $this->withToken($token)->post('/api/v1/readings', [])->assertStatus(422);

        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonValidationErrors('kode_perangkat');
    }

    public function test_the_firmware_version_is_stored(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device, ['firmware_version' => '1.2.0']))
            ->assertCreated();

        $this->assertSame('1.2.0', $device->fresh()->firmware_version);
    }

    public function test_a_device_is_limited_to_twenty_requests_per_minute(): void
    {
        [$device, $token] = $this->deviceWithToken();

        for ($i = 0; $i < 20; $i++) {
            $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device))->assertCreated();
        }

        $this->withToken($token)->postJson('/api/v1/readings', $this->payload($device))
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_the_device_limit_does_not_affect_other_devices(): void
    {
        [$a, $tokenA] = $this->deviceWithToken();
        [$b, $tokenB] = $this->deviceWithToken();

        for ($i = 0; $i < 20; $i++) {
            $this->withToken($tokenA)->postJson('/api/v1/readings', $this->payload($a))->assertCreated();
        }
        $this->withToken($tokenA)->postJson('/api/v1/readings', $this->payload($a))->assertStatus(429);

        $this->withToken($tokenB)->postJson('/api/v1/readings', $this->payload($b))->assertCreated();
    }

    public function test_requests_are_limited_per_ip_even_without_a_valid_token(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->withToken('salah')->postJson('/api/v1/readings', [])->assertUnauthorized();
        }

        $this->withToken('salah')->postJson('/api/v1/readings', [])->assertStatus(429);
    }

}