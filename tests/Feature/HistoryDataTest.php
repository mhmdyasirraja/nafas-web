<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\SensorReading;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('history.data', ['device' => 1]))->assertRedirect(route('login'));
        $this->get(route('history'))->assertRedirect(route('login'));
    }

    public function test_owner_gets_aggregated_points(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->create(['user_id' => $user->id]);
        SensorReading::create([
            'device_id' => $device->id,
            'co_ppm' => 33.3,
            'status_level' => 'waspada',
            'sensor_status' => 'ok',
            'recorded_at' => CarbonImmutable::now()->subMinutes(10),
        ]);

        $this->actingAs($user)
            ->getJson(route('history.data', ['device' => $device->id, 'range' => '1h']))
            ->assertOk()
            ->assertJsonPath('range', '1h')
            ->assertJsonPath('bucket_seconds', 60)
            ->assertJsonStructure(['device_id', 'range', 'bucket_seconds', 'from', 'to', 'points'])
            ->assertJsonCount(1, 'points')
            ->assertJsonPath('points.0.ppm', 33.3)
            ->assertJsonPath('points.0.level', 'waspada');
    }

    public function test_range_defaults_to_24h(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->getJson(route('history.data', ['device' => $device->id]))
            ->assertOk()
            ->assertJsonPath('range', '24h');
    }

    public function test_other_users_device_returns_404(): void
    {
        $user = User::factory()->create();
        $foreign = Device::factory()->create(); // dimiliki user lain

        $this->actingAs($user)
            ->getJson(route('history.data', ['device' => $foreign->id]))
            ->assertNotFound();
    }

    public function test_invalid_input_returns_422(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->getJson(route('history.data', ['device' => $device->id, 'range' => '999d']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('range');

        $this->actingAs($user)
            ->getJson(route('history.data'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('device');
    }

    public function test_page_falls_back_to_first_own_device(): void
    {
        $user = User::factory()->create();
        $mine = Device::factory()->create(['user_id' => $user->id, 'name' => 'Mobil A']);
        $foreign = Device::factory()->create();

        $this->actingAs($user)
            ->get(route('history', ['device' => $foreign->id]))
            ->assertOk()
            ->assertViewHas('device', fn($d) => $d->is($mine));
    }

    public function test_page_lists_only_own_devices(): void
    {
        $user = User::factory()->create();
        Device::factory()->create(['user_id' => $user->id, 'name' => 'Mobil A']);
        Device::factory()->create(['user_id' => $user->id, 'name' => 'Mobil B']);
        Device::factory()->create(['name' => 'Rahasia']); // milik user lain

        $this->actingAs($user)
            ->get(route('history', ['range' => '7d']))
            ->assertOk()
            ->assertViewHas('range', \App\Enums\HistoryRange::SevenDays)
            ->assertSee('Mobil A')
            ->assertSee('Mobil B')
            ->assertDontSee('Rahasia')
            ->assertSee('data-history-url', false);
    }

    public function test_page_shows_empty_state_without_devices(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('history'))
            ->assertOk()
            ->assertSee('Belum ada perangkat terdaftar')
            ->assertDontSee('data-history-url', false);
    }

    public function test_page_shows_latest_reading_and_thresholds(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->create([
            'user_id' => $user->id,
            'warning_ppm' => 18,
            'danger_ppm' => 35,
        ]);
        SensorReading::create([
            'device_id' => $device->id,
            'co_ppm' => 128,
            'status_level' => 'bahaya',
            'sensor_status' => 'ok',
            'recorded_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('history', ['device' => $device->id]))
            ->assertOk()
            ->assertSee('128 ppm')
            ->assertSee('Waspada 18 ppm');
    }
}