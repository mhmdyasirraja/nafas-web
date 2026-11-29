<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceManageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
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

    public function test_owner_can_update_and_config_version_bumps_when_config_changes(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();

        $this->actingAs($user)
            ->put(route('devices.update', $device), $this->payload(['name' => 'Nama Baru', 'danger_ppm' => 40]))
            ->assertRedirect(route('devices.index'));

        $device->refresh();
        $this->assertSame('Nama Baru', $device->name);
        $this->assertSame(40, $device->danger_ppm);
        $this->assertSame(2, $device->config_version);
    }

    public function test_config_version_stays_when_only_name_changes(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();

        $this->actingAs($user)
            ->put(route('devices.update', $device), $this->payload(['name' => 'Cuma Nama']))
            ->assertRedirect(route('devices.index'));

        $this->assertSame(1, $device->refresh()->config_version);
    }

    public function test_update_cannot_change_owner_code_or_token(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $originalCode = $device->device_code;
        $originalHash = $device->token_hash;

        $this->actingAs($user)->put(route('devices.update', $device), $this->payload([
            'user_id' => $other->id,
            'device_code' => 'HACK-1',
            'token_hash' => str_repeat('a', 64),
        ]));

        $device->refresh();
        $this->assertSame($user->id, $device->user_id);
        $this->assertSame($originalCode, $device->device_code);
        $this->assertSame($originalHash, $device->token_hash);
    }

    public function test_other_user_cannot_update_device(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $device = Device::factory()->for($owner)->create(['name' => 'Asli']);

        $this->actingAs($intruder)
            ->put(route('devices.update', $device), $this->payload(['name' => 'Diretas']))
            ->assertForbidden();

        $this->assertSame('Asli', $device->refresh()->name);
    }

    public function test_owner_can_delete_device(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete(route('devices.destroy', $device))
            ->assertRedirect(route('devices.index'));

        $this->assertModelMissing($device);
    }

    public function test_other_user_cannot_delete_device(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $device = Device::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->delete(route('devices.destroy', $device))
            ->assertForbidden();

        $this->assertModelExists($device);
    }

    public function test_guest_cannot_update_or_delete(): void
    {
        $device = Device::factory()->create();

        $this->put(route('devices.update', $device), $this->payload())->assertRedirect('/login');
        $this->delete(route('devices.destroy', $device))->assertRedirect('/login');
        $this->assertModelExists($device);
    }

    public function test_index_renders_edit_and_delete_modals_for_own_device(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('devices.index'))
            ->assertOk()
            ->assertSee('edit-device-' . $device->id)
            ->assertSee('delete-device-' . $device->id);
    }

    public function test_failed_update_uses_named_error_bag_and_shows_message(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->for($user)->create();
        $payload = $this->payload([
            'warning_ppm' => 40,
            'danger_ppm' => 35,
            '_editing' => $device->id,
        ]);

        $this->actingAs($user)
            ->from(route('devices.index'))
            ->put(route('devices.update', $device), $payload)
            ->assertRedirect(route('devices.index'))
            ->assertSessionHasErrors('warning_ppm', null, 'updateDevice');

        // Bag default (dibaca modal "Tambah perangkat") harus tetap kosong.
        $this->assertTrue(session('errors')->getBag('default')->isEmpty());

        $this->actingAs($user)
            ->from(route('devices.index'))
            ->followingRedirects()
            ->put(route('devices.update', $device), $payload)
            ->assertSee('Ambang Waspada harus lebih kecil dari ambang Bahaya.');
    }
}