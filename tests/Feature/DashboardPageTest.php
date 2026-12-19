<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Device;
use App\Enums\AlertLevel;
use App\Enums\HistoryRange;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Enums\DashboardState;
use App\Enums\EventType;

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
        $this->actingAs($this->userWithReading('bahaya', 50))->get('/dashboard')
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
        // Default online; test offline menimpa last_seen_at.
        $dev = Device::factory()->for($user)->create(array_merge(['last_seen_at' => now()], $device));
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

    public function test_activity_lists_five_newest_events_only(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        foreach (range(0, 5) as $i) {
            $device->events()->create([
                'type' => 'status_changed',
                'message' => "Kejadian {$i}",
                'occurred_at' => now()->subMinutes($i),
            ]);
        }

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Kejadian 0')
            ->assertSee('Kejadian 4')
            ->assertDontSee('Kejadian 5');
    }

    public function test_activity_never_shows_other_devices_events(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create();
        $foreign = Device::factory()->create();
        $foreign->events()->create(['type' => 'connected', 'message' => 'Pesan Orang', 'occurred_at' => now()]);

        $this->actingAs($user)->get('/dashboard')->assertDontSee('Pesan Orang');
    }

    public function test_activity_empty_state(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create();

        $this->actingAs($user)->get('/dashboard')->assertSee('Belum ada aktivitas');
    }

    public function test_activity_shows_ppm_and_wib_time_labels(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 05:00:00', 'UTC'));

        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $device->events()->create([
            'type' => 'status_changed',
            'level' => 'bahaya',
            'co_ppm' => 128,
            'message' => 'Bahaya · Alarm diaktifkan',
            'occurred_at' => CarbonImmutable::parse('2026-12-05 03:24:00', 'UTC'),
        ]);
        $device->events()->create([
            'type' => 'connected',
            'message' => 'Perangkat terhubung',
            'occurred_at' => CarbonImmutable::parse('2026-12-04 03:00:00', 'UTC'),
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Bahaya · Alarm diaktifkan')
            ->assertSee('128 ppm')
            ->assertSee('10:24')
            ->assertSee('Kemarin');
    }

    public function test_activity_does_not_claim_telegram_was_sent(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $device->events()->create(['type' => 'status_changed', 'level' => 'waspada', 'co_ppm' => 25, 'message' => 'Waspada · CO meningkat', 'occurred_at' => now()]);

        $this->actingAs($user)->get('/dashboard')->assertDontSee('Telegram dipicu');
    }

    public function test_telegram_connected_when_chat_id_is_set(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['telegram_chat_id' => '-1001234567']);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Telegram: terhubung')
            ->assertDontSee('-1001234567'); // ID lengkap tidak boleh tampil
    }

    public function test_telegram_not_connected_links_to_devices(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['telegram_chat_id' => null]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Telegram: belum terhubung')
            ->assertSee('Atur di halaman Perangkat');
    }

    public function test_cooldown_text_comes_from_config(): void
    {
        config(['nafas.alert_cooldown_seconds' => 600]);
        $user = User::factory()->create();
        Device::factory()->for($user)->create();

        $html = $this->actingAs($user)->get('/pemberitahuan')->getContent();

        // Toleran terhadap pemecahan baris oleh formatter Blade (T35).
        $this->assertMatchesRegularExpression('/minimum\s+10\s+menit/', $html);
    }

    public function test_range_defaults_to_one_hour(): void
    {
        $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard')
            ->assertViewHas('range', HistoryRange::OneHour);
    }

    public function test_valid_range_query_is_used(): void
    {
        $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard?range=7d')
            ->assertViewHas('range', HistoryRange::SevenDays);
    }

    public function test_invalid_range_falls_back_to_one_hour(): void
    {
        $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard?range=abc')
            ->assertOk()
            ->assertViewHas('range', HistoryRange::OneHour);
    }

    public function test_chart_section_points_to_history_data_with_device_thresholds(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create(['warning_ppm' => 20, 'danger_ppm' => 40]);

        $this->actingAs($user)->get('/dashboard?range=24h')
            ->assertSee(e(route('history.data', ['device' => $device->id, 'range' => '24h'])), false)
            ->assertSee('data-warning-ppm="20"', false)
            ->assertSee('data-danger-ppm="40"', false);
    }

    public function test_range_tabs_and_history_link_keep_the_selected_device(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertSee(e(route('dashboard', ['device' => $device->id, 'range' => '7d'])), false)
            ->assertSee(e(route('history', ['device' => $device->id, 'range' => '1h'])), false);
    }

    public function test_device_selector_keeps_the_range(): void
    {
        $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard?range=7d')
            ->assertSee('<input type="hidden" name="range" value="7d">', false);
    }

    public function test_chart_is_absent_without_devices(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertDontSee('data-history-url', false);
    }


    public function test_page_marks_the_four_live_regions(): void
    {
        $html = $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard')->getContent();

        foreach (['banner', 'co-now', 'device', 'activity'] as $name) {
            $this->assertStringContainsString('data-live="' . $name . '"', $html);
        }
    }

    public function test_poll_interval_comes_from_config(): void
    {
        $user = $this->userWithReading('aman', 12);

        $this->actingAs($user)->get('/dashboard')->assertViewHas('pollSeconds', 5);

        config(['nafas.dashboard_poll_seconds' => 8]);
        $this->actingAs($user)->get('/dashboard')->assertViewHas('pollSeconds', 8);
    }

    public function test_data_endpoint_requires_login(): void
    {
        $this->getJson('/dashboard/data?device=1')->assertUnauthorized();
    }

    public function test_data_endpoint_requires_a_device_id(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/dashboard/data')->assertStatus(422);
    }

    public function test_data_endpoint_returns_status_and_rendered_regions(): void
    {
        $user = $this->userWithReading('bahaya', 50, ['last_seen_at' => now()]);
        $device = $user->devices()->first();

        $response = $this->actingAs($user)->getJson('/dashboard/data?device=' . $device->id)
            ->assertOk()
            ->assertJsonPath('level', 'bahaya')
            ->assertJsonPath('online', true);

        $this->assertEquals(50, $response->json('ppm'));

        $html = $response->json('html');
        foreach (['banner', 'co-now', 'device', 'activity'] as $name) {
            $this->assertStringContainsString('data-live="' . $name . '"', $html);
        }
        $this->assertStringContainsString('Bahaya — segera menuju udara segar', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_data_endpoint_for_device_without_reading_is_not_safe(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();

        $response = $this->actingAs($user)->getJson('/dashboard/data?device=' . $device->id)->assertOk();

        $this->assertNull($response->json('level'));
        $this->assertNull($response->json('ppm'));
        $this->assertStringContainsString('Menunggu data', $response->json('html'));
    }

    public function test_data_endpoint_offline_device_does_not_claim_buzzer_state(): void
    {
        $user = $this->userWithReading('bahaya', 50, ['last_seen_at' => now()->subHour()]);
        $device = $user->devices()->first();

        $response = $this->actingAs($user)->getJson('/dashboard/data?device=' . $device->id)
            ->assertJsonPath('online', false);

        $this->assertStringNotContainsString('Berbunyi', $response->json('html'));
    }

    public function test_data_endpoint_never_serves_another_users_device(): void
    {
        $foreign = Device::factory()->create();

        $this->actingAs(User::factory()->create())
            ->getJson('/dashboard/data?device=' . $foreign->id)
            ->assertNotFound();
    }

    public function test_page_exposes_polling_hooks_for_the_selected_device(): void
    {
        $user = $this->userWithReading('aman', 12);
        $device = $user->devices()->first();

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('data-dashboard-live', false)
            ->assertSee(e(route('dashboard.data', ['device' => $device->id])), false)
            ->assertSee('data-poll-seconds="5"', false);
    }

    public function test_server_html_never_claims_automatic_updates(): void
    {
        $html = $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard')->getContent();

        // Teks itu hanya boleh disuntikkan JS setelah polling berhasil.
        $this->assertStringNotContainsString('Diperbarui setiap', $html);
        $this->assertMatchesRegularExpression('/data-poll-note\s+class="hidden"/', $html);
    }

    public function test_poll_interval_is_rendered_from_config(): void
    {
        config(['nafas.dashboard_poll_seconds' => 8]);

        $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard')
            ->assertSee('data-poll-seconds="8"', false);
    }

    public function test_co_card_is_rendered_exactly_once(): void
    {
        $html = $this->actingAs($this->userWithReading('aman', 12))->get('/dashboard')->getContent();

        // Sisa markup lama membuat kartu muncul ganda dan merusak grid.
        $this->assertSame(1, substr_count($html, 'id="co-now-title"'));
        $this->assertSame(1, substr_count($html, 'data-live="co-now"'));
    }

    public function test_offline_device_with_last_safe_reading_is_not_shown_as_safe(): void
    {
        $user = $this->userWithReading('aman', 12, ['last_seen_at' => now()->subHour()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Perangkat tidak mengirim data')
            ->assertSee('Kondisi udara saat ini tidak diketahui')
            ->assertDontSee('Pemantauan aktif, kondisi terpantau aman')
            ->assertViewHas('status', fn($s) => $s->state === DashboardState::Offline);
    }

    public function test_offline_device_still_reports_the_last_known_danger(): void
    {
        $user = $this->userWithReading('bahaya', 85, ['last_seen_at' => now()->subHour()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Status terakhir sebelum terputus: Bahaya');
    }

    public function test_sensor_error_hides_the_ppm_and_says_what_to_do(): void
    {
        $user = $this->userWithReading('aman', 0, ['sensor_status' => 'error']);

        $html = $this->actingAs($user)->get('/dashboard')
            ->assertSee('Sensor bermasalah — data mungkin tidak akurat')
            ->assertSee('Periksa perangkat dan sensornya')
            ->assertDontSee('Pemantauan aktif, kondisi terpantau aman')
            ->getContent();

        $this->assertStringContainsString('aria-label="Pembacaan CO tidak ditampilkan karena sensor bermasalah"', $html);
        $this->assertStringNotContainsString('aria-label="Karbon monoksida', $html);
    }

    public function test_warming_up_sensor_hides_the_ppm(): void
    {
        $user = $this->userWithReading('aman', 3, ['sensor_status' => 'warming_up']);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Sensor sedang memanaskan')
            ->assertDontSee('Pemantauan aktif, kondisi terpantau aman')
            ->assertDontSee('aria-label="Karbon monoksida', false);
    }

    public function test_offline_takes_priority_over_a_stale_sensor_state(): void
    {
        $user = $this->userWithReading('aman', 12, ['last_seen_at' => now()->subHour(), 'sensor_status' => 'error']);

        $this->actingAs($user)->get('/dashboard')
            ->assertViewHas('status', fn($s) => $s->state === DashboardState::Offline);
    }

    public function test_healthy_online_device_still_shows_its_level(): void
    {
        $this->actingAs($this->userWithReading('waspada', 25))->get('/dashboard')
            ->assertViewHas('status', fn($s) => $s->state === DashboardState::Normal && $s->level === AlertLevel::Waspada);
    }

    public function test_data_endpoint_reports_the_state(): void
    {
        $user = $this->userWithReading('aman', 12, ['last_seen_at' => now()->subHour()]);
        $device = $user->devices()->first();

        $this->actingAs($user)->getJson('/dashboard/data?device=' . $device->id)
            ->assertOk()
            ->assertJsonPath('state', 'offline')
            ->assertJsonPath('level', null);
    }

    public function test_sensor_error_reading_stored_without_a_level_shows_the_sensor_error_state(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create(['last_seen_at' => now(), 'sensor_status' => 'error']);
        $device->readings()->create([
            'co_ppm' => null,
            'status_level' => null,
            'sensor_status' => 'error',
            'recorded_at' => now(),
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Sensor bermasalah — data mungkin tidak akurat')
            ->assertViewHas('status', fn($s) => $s->state === DashboardState::SensorError);
    }

    public function test_telegram_events_appear_in_the_activity_feed_without_breaking_the_page(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $device->events()->create([
            'type' => EventType::TelegramSent,
            'level' => 'bahaya',
            'message' => 'Telegram terkirim · Bahaya',
            'occurred_at' => now(),
        ]);
        $device->events()->create([
            'type' => EventType::TelegramFailed,
            'level' => 'waspada',
            'message' => 'Telegram gagal terkirim · Waspada',
            'occurred_at' => now()->subMinute(),
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Telegram terkirim · Bahaya')
            ->assertSee('Telegram gagal terkirim · Waspada');
    }
}