<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRecipientTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_has_the_recipient_modal_without_exposing_the_current_id(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['telegram_chat_id' => '-1001234567']);

        $this->actingAs($user)->get('/pemberitahuan')
            ->assertOk()
            ->assertSee('edit-recipient')
            ->assertSee('Putuskan Telegram')
            ->assertDontSee('-1001234567');
    }

    public function test_owner_can_set_a_new_chat_id(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create(['telegram_chat_id' => null, 'config_version' => 3]);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), ['telegram_chat_id' => '-1009876543'])
            ->assertRedirect(route('notifications', ['device' => $device->id]));

        $device->refresh();
        $this->assertSame('-1009876543', $device->telegram_chat_id);
        $this->assertSame(3, $device->config_version);
    }

    public function test_invalid_chat_id_is_rejected_in_its_own_error_bag(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create(['telegram_chat_id' => '111222333']);

        $this->actingAs($user)
            ->from(route('notifications'))
            ->patch(route('notifications.update', $device), ['telegram_chat_id' => 'abc'])
            ->assertRedirect(route('notifications'))
            ->assertSessionHasErrorsIn('notificationSettings', 'telegram_chat_id');

        $this->assertSame('111222333', $device->fresh()->telegram_chat_id);
    }

    public function test_empty_chat_id_disconnects_telegram(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create(['telegram_chat_id' => '111222333']);

        $this->actingAs($user)
            ->patch(route('notifications.update', $device), ['telegram_chat_id' => '']);

        $this->assertNull($device->fresh()->telegram_chat_id);
    }

    public function test_other_users_device_recipient_cannot_be_changed(): void
    {
        $user = User::factory()->create();
        $foreign = Device::factory()->create(['telegram_chat_id' => '555666777']);

        $this->actingAs($user)
            ->patch(route('notifications.update', $foreign), ['telegram_chat_id' => '1'])
            ->assertForbidden();

        $this->assertSame('555666777', $foreign->fresh()->telegram_chat_id);
    }
}