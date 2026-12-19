<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationLastDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function makeNotification(Device $device, string $status, ?string $error = null): void
    {
        $device->notifications()->create([
            'level' => 'bahaya',
            'channel' => 'telegram',
            'message' => 'pesan uji',
            'status' => $status,
            'error' => $error,
        ]);
    }

    public function test_shows_empty_message_when_nothing_was_sent(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create();

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertOk()
            ->assertSee('Pengiriman terakhir')
            ->assertSee('Belum ada pesan yang dikirim');
    }

    public function test_shows_a_sent_notification(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $this->makeNotification($device, 'sent');

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertSee('Terkirim')
            ->assertSee('Status Bahaya')
            ->assertDontSee('Belum ada pesan yang dikirim');
    }

    public function test_shows_the_failure_reason(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $this->makeNotification($device, 'failed', 'Telegram menolak permintaan: chat not found');

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertSee('Gagal')
            ->assertSee('chat not found');
    }

    public function test_shows_only_the_latest_notification(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $this->makeNotification($device, 'failed', 'alasan lama');
        $this->makeNotification($device, 'sent');

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertSee('Terkirim')
            ->assertDontSee('alasan lama');
    }

    public function test_does_not_show_other_devices_notifications(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create();
        $foreign = Device::factory()->create();
        $this->makeNotification($foreign, 'failed', 'rahasia orang lain');

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertDontSee('rahasia orang lain');
    }
}