<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_a_switch_for_each_trigger(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create();

        $response = $this->actingAs($user)->get('/pemberitahuan')->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'role="switch"'));
    }

    public function test_owner_can_turn_off_warning_and_keep_danger_on(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create([
            'notify_on_warning' => true,
            'notify_on_danger' => true,
        ]);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), [
                'notify_on_warning' => '0',
                'notify_on_danger' => '1',
            ])
            ->assertRedirect(route('notifications', ['device' => $device->id]))
            ->assertSessionHas('status');

        $device->refresh();
        $this->assertFalse($device->notify_on_warning);
        $this->assertTrue($device->notify_on_danger);
    }

    public function test_saving_switches_does_not_bump_config_version(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create(['config_version' => 4]);

        $this->actingAs($user)->patch(route('notifications.update', $device), [
            'notify_on_warning' => '0',
            'notify_on_danger' => '0',
        ]);

        $this->assertSame(4, $device->fresh()->config_version);
    }

    public function test_success_message_is_shown_after_saving(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->patch(route('notifications.update', $device), [
                'notify_on_warning' => '1',
                'notify_on_danger' => '1',
            ])
            ->assertSee('Pengaturan pemberitahuan disimpan.');
    }

    public function test_other_users_device_cannot_be_changed(): void
    {
        $user = User::factory()->create();
        $foreign = Device::factory()->create(['notify_on_warning' => true]);

        $this->actingAs($user)
            ->patch(route('notifications.update', $foreign), ['notify_on_warning' => '0'])
            ->assertForbidden();

        $this->assertTrue($foreign->fresh()->notify_on_warning);
    }
}