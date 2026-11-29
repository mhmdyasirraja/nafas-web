<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceStoreTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Mobil Saya',
            'warning_ppm' => 18,
            'danger_ppm' => 35,
            'send_interval_seconds' => 5,
            'buzzer_max_seconds' => 60,
            'notify_on_warning' => 1,
            'notify_on_danger' => 1,
        ], $override);
    }

    public function test_user_can_register_device_and_token_is_shown_once(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('devices.store'), $this->validPayload());

        $response->assertRedirect(route('devices.index'));
        $response->assertSessionHas('new_device');

        $device = $user->devices()->firstOrFail();
        $plain = session('new_device.token');

        $this->assertSame(hash('sha256', $plain), $device->token_hash);
        $this->assertNotSame($plain, $device->token_hash);
        $this->assertStringStartsWith('CO-', $device->device_code);

        // Request berikutnya: token sudah tidak ada.
        $this->actingAs($user)->get(route('devices.index'))->assertSessionMissing('new_device');
    }

    public function test_client_cannot_override_owner_or_token_fields(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('devices.store'), $this->validPayload([
            'user_id' => $other->id,
            'device_code' => 'HACK-1',
            'token_hash' => str_repeat('a', 64),
        ]));

        $device = Device::firstOrFail();
        $this->assertSame($user->id, $device->user_id);
        $this->assertNotSame('HACK-1', $device->device_code);
        $this->assertNotSame(str_repeat('a', 64), $device->token_hash);
    }

    public function test_warning_threshold_must_be_lower_than_danger(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('devices.index'))
            ->post(route('devices.store'), $this->validPayload(['warning_ppm' => 40, 'danger_ppm' => 35]))
            ->assertRedirect(route('devices.index'))
            ->assertSessionHasErrors('warning_ppm');

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_telegram_chat_id_accepts_negative_group_ids_but_not_text(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('devices.store'), $this->validPayload(['telegram_chat_id' => '-1001234567890']))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->post(route('devices.store'), $this->validPayload(['name' => 'Mobil Dua', 'telegram_chat_id' => 'abc']))
            ->assertSessionHasErrors('telegram_chat_id');
    }

    public function test_guest_cannot_store_device(): void
    {
        $this->post(route('devices.store'), $this->validPayload())->assertRedirect('/login');
    }
}