<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationSettingsUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function deviceFor(User $user, array $attributes = []): Device
    {
        return Device::factory()->for($user)->create(array_merge([
            'telegram_chat_id' => '-1001111',
            'notify_on_warning' => true,
            'notify_on_danger' => true,
            'config_version' => 3,
        ], $attributes));
    }

    public function test_owner_updates_the_three_telegram_fields_without_touching_config_version(): void
    {
        $user = User::factory()->create();
        $device = $this->deviceFor($user);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), [
                'telegram_chat_id' => '987654321',
                'notify_on_warning' => '0',
                'notify_on_danger' => '1',
            ])
            ->assertRedirect(route('notifications', ['device' => $device->id]))
            ->assertSessionHasNoErrors();

        $device->refresh();

        $this->assertSame('987654321', (string) $device->telegram_chat_id);
        $this->assertFalse((bool) $device->notify_on_warning);
        $this->assertTrue((bool) $device->notify_on_danger);
        $this->assertSame(3, $device->config_version);
    }

    public function test_a_single_field_can_be_sent_alone(): void
    {
        $user = User::factory()->create();
        $device = $this->deviceFor($user);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), ['notify_on_warning' => '0'])
            ->assertRedirect();

        $device->refresh();

        $this->assertFalse((bool) $device->notify_on_warning);
        $this->assertSame('-1001111', (string) $device->telegram_chat_id);
        $this->assertTrue((bool) $device->notify_on_danger);
    }

    public function test_an_empty_chat_id_disconnects_telegram(): void
    {
        $user = User::factory()->create();
        $device = $this->deviceFor($user);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), ['telegram_chat_id' => ''])
            ->assertRedirect();

        $this->assertNull($device->fresh()->telegram_chat_id);
    }

    public function test_an_invalid_chat_id_is_rejected_in_its_own_error_bag(): void
    {
        $user = User::factory()->create();
        $device = $this->deviceFor($user);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), ['telegram_chat_id' => 'abc'])
            ->assertSessionHasErrors('telegram_chat_id', null, 'notificationSettings');

        $this->assertSame('-1001111', (string) $device->fresh()->telegram_chat_id);
    }

    public function test_other_fields_in_the_request_are_ignored(): void
    {
        $user = User::factory()->create();
        $device = $this->deviceFor($user, ['name' => 'Asli', 'warning_ppm' => 18, 'danger_ppm' => 35]);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), [
                'notify_on_danger' => '0',
                'name' => 'Diganti',
                'warning_ppm' => 99,
                'user_id' => 999,
            ])
            ->assertRedirect();

        $device->refresh();

        $this->assertSame('Asli', $device->name);
        $this->assertSame(18, (int) $device->warning_ppm);
        $this->assertSame($user->id, (int) $device->user_id);
        $this->assertSame(3, $device->config_version);
    }

    public function test_another_users_device_is_forbidden_and_unchanged(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $device = $this->deviceFor($owner);

        $this->actingAs($intruder)
            ->patch(route('notifications.update', $device), ['notify_on_danger' => '0'])
            ->assertForbidden();

        $this->assertTrue((bool) $device->fresh()->notify_on_danger);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $device = $this->deviceFor(User::factory()->create());

        $this->patch(route('notifications.update', $device), ['notify_on_danger' => '0'])
            ->assertRedirect('/login');
    }
}