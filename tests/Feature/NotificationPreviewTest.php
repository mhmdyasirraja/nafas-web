<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Models\Device;
use App\Models\User;
use App\Support\AlertMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_is_the_exact_message_the_sender_would_produce(): void
    {
        // Waktu dibekukan: pesan memuat menit, jadi tanpa ini test bisa gagal tepat saat pergantian menit.
        $this->freezeTime();

        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create([
            'name' => 'Nafas Uji',
            'location' => 'Garasi rumah',
            'danger_ppm' => 50,
        ]);

        $expected = AlertMessage::for($device, AlertLevel::Bahaya, 60, now());

        $response = $this->actingAs($user)->get('/pemberitahuan')->assertOk();

        // Per baris: setiap baris pesan asli harus ada di halaman (baris kosong dilewati).
        foreach (explode("\n", $expected) as $line) {
            if (filled($line)) {
                $response->assertSee($line);
            }
        }
    }

    public function test_preview_uses_the_selected_devices_threshold(): void
    {
        $this->freezeTime();

        $user = User::factory()->create();
        Device::factory()->for($user)->create(['danger_ppm' => 35]);
        $second = Device::factory()->for($user)->create(['name' => 'Perangkat Kedua', 'danger_ppm' => 80]);

        $expected = AlertMessage::for($second, AlertLevel::Bahaya, 90, now());

        $this->actingAs($user)->get('/pemberitahuan?device='.$second->id)
            ->assertOk()
            ->assertSee(explode("\n", $expected)[1]); // baris "Konsentrasi CO: ... ppm"
    }

    public function test_user_supplied_location_is_escaped_in_the_preview(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['location' => '<script>alert(1)</script>']);

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}