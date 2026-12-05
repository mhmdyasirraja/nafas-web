<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Device;
use App\Enums\AlertLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_without_devices_sees_empty_state(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada perangkat');
    }

    public function test_selector_lists_only_own_devices(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['name' => 'Milik Saya']);
        Device::factory()->create(['name' => 'Milik Orang']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Milik Saya')
            ->assertDontSee('Milik Orang');
    }

    public function test_device_query_selects_that_device(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['name' => 'Alfa']);
        $beta = Device::factory()->for($user)->create(['name' => 'Beta']);

        $this->actingAs($user)->get('/dashboard?device=' . $beta->id)
            ->assertViewHas('device', fn($d) => $d->id === $beta->id);
    }

    public function test_foreign_device_query_falls_back_to_own_device(): void
    {
        $user = User::factory()->create();
        $own = Device::factory()->for($user)->create(['name' => 'Milik Saya']);
        $foreign = Device::factory()->create(['name' => 'Milik Orang']);

        $this->actingAs($user)->get('/dashboard?device=' . $foreign->id)
            ->assertOk()
            ->assertViewHas('device', fn($d) => $d->id === $own->id)
            ->assertDontSee('Milik Orang');
    }

    public function test_status_comes_from_latest_reading(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $device->readings()->create([
            'co_ppm' => 50,
            'status_level' => 'bahaya',
            'sensor_status' => 'ok',
            'recorded_at' => now(),
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertViewHas('status', fn($s) => $s->level === AlertLevel::Bahaya);
    }

    public function test_device_without_reading_is_not_shown_as_safe(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertViewHas('status', fn($s) => $s->level === null);
    }

    private function userWithReading(string $level, float $ppm, array $device = []): User
    {
        $user = User::factory()->create();
        $dev = Device::factory()->for($user)->create($device);
        $dev->readings()->create([
            'co_ppm' => $ppm,
            'status_level' => $level,
            'sensor_status' => 'ok',
            'recorded_at' => now(),
        ]);

        return $user;
    }

    public function test_banner_for_aman(): void
    {
        $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard')
            ->assertSee('Pemantauan aktif, kondisi terpantau aman')
            ->assertSee('role="status"', false);
    }

    public function test_banner_for_waspada(): void
    {
        $this->actingAs($this->userWithReading('waspada', 25))->get('/dashboard')
            ->assertSee('Waspada — kadar CO meningkat')
            ->assertSee('role="status"', false);
    }

    public function test_banner_for_bahaya_is_an_alert(): void
    {
        $this->actingAs($this->userWithReading('bahaya', 50))->get('/dashboard')
            ->assertSee('Bahaya — segera menuju udara segar')
            ->assertSee('role="alert"', false);
    }

    public function test_online_device_card_shows_connected_and_derived_labels(): void
    {
        $user = $this->userWithReading('bahaya', 50, ['last_seen_at' => now(), 'sensor_status' => 'ok']);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Status perangkat')
            ->assertSee('Terhubung')
            ->assertSee('Normal')
            ->assertSee('Berbunyi')
            ->assertSee('Merah · menyala');
    }

    public function test_offline_device_does_not_claim_buzzer_or_led_state(): void
    {
        $user = $this->userWithReading('bahaya', 50, ['last_seen_at' => now()->subHour()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Terputus')
            ->assertSee('Tidak diketahui')
            ->assertDontSee('Berbunyi')
            ->assertDontSee('Merah · menyala');
    }

    public function test_sensor_error_is_shown_on_card(): void
    {
        $user = $this->userWithReading('aman', 12, ['last_seen_at' => now(), 'sensor_status' => 'error']);

        $this->actingAs($user)->get('/dashboard')->assertSee('Bermasalah');
    }

    public function test_test_alarm_feature_stays_cancelled(): void
    {
        $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard')
            ->assertDontSee('Tes Alarm');
    }
}