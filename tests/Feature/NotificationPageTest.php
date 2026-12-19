<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/pemberitahuan')->assertRedirect('/login');
    }

    public function test_user_without_devices_sees_empty_state(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/pemberitahuan')
            ->assertOk()
            ->assertSee('Belum ada perangkat');
    }

    public function test_connected_device_shows_masked_chat_id(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['telegram_chat_id' => '-1001234567']);

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertOk()
            ->assertSee("\u{2022}\u{2022}\u{2022}\u{2022} 4567")
            ->assertDontSee('-1001234567')   // ID lengkap tidak boleh tampil di halaman
            ->assertSee('Terhubung');
    }

    public function test_device_without_chat_id_shows_not_connected(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['telegram_chat_id' => null]);

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertOk()
            ->assertSee('Belum terhubung');
    }

    public function test_page_never_lists_other_users_devices(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['name' => 'Milik Saya']);
        Device::factory()->create(['name' => 'Milik Orang', 'telegram_chat_id' => '999888777']);

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertSee('Milik Saya')
            ->assertDontSee('Milik Orang')
            ->assertDontSee('999888777');
    }

    public function test_foreign_device_query_falls_back_to_own_device(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['name' => 'Milik Saya']);
        $foreign = Device::factory()->create(['telegram_chat_id' => '999888777']);

        $this->actingAs($user)->get('/pemberitahuan?device=' . $foreign->id)
            ->assertOk()
            ->assertSee('Milik Saya')
            ->assertDontSee('999888777');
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
}