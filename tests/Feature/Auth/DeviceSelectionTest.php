<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use App\Support\DeviceSelection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class DeviceSelectionTest extends TestCase
{
    use RefreshDatabase;

    private function requestFor(User $user, array $query = []): Request
    {
        $request = Request::create('/dashboard', 'GET', $query);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    public function test_lists_only_own_devices_ordered_by_name(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['name' => 'Beta']);
        Device::factory()->for($user)->create(['name' => 'Alfa']);
        Device::factory()->create(['name' => 'Milik Orang']);

        $selection = DeviceSelection::fromRequest($this->requestFor($user));

        $this->assertSame(['Alfa', 'Beta'], $selection->devices->pluck('name')->all());
    }

    public function test_defaults_to_the_first_device_by_name(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['name' => 'Beta']);
        $alfa = Device::factory()->for($user)->create(['name' => 'Alfa']);

        $selection = DeviceSelection::fromRequest($this->requestFor($user));

        $this->assertSame($alfa->id, $selection->device->id);
    }

    public function test_selects_the_requested_own_device(): void
    {
        $user = User::factory()->create();
        Device::factory()->for($user)->create(['name' => 'Alfa']);
        $beta = Device::factory()->for($user)->create(['name' => 'Beta']);

        $selection = DeviceSelection::fromRequest($this->requestFor($user, ['device' => $beta->id]));

        $this->assertSame($beta->id, $selection->device->id);
    }

    public function test_foreign_device_id_falls_back_to_own_first_device(): void
    {
        $user = User::factory()->create();
        $own = Device::factory()->for($user)->create(['name' => 'Milik Saya']);
        $foreign = Device::factory()->create(['name' => 'Milik Orang']);

        $selection = DeviceSelection::fromRequest($this->requestFor($user, ['device' => $foreign->id]));

        $this->assertSame($own->id, $selection->device->id);
        $this->assertFalse($selection->devices->contains('id', $foreign->id));
    }

    public function test_garbage_device_query_falls_back_to_first_device(): void
    {
        $user = User::factory()->create();
        $own = Device::factory()->for($user)->create();

        foreach (['abc', '0', '-1', ''] as $garbage) {
            $selection = DeviceSelection::fromRequest($this->requestFor($user, ['device' => $garbage]));

            $this->assertSame($own->id, $selection->device->id, "Query '{$garbage}' harus jatuh ke perangkat pertama.");
        }
    }

    public function test_user_without_devices_has_no_selection(): void
    {
        $selection = DeviceSelection::fromRequest($this->requestFor(User::factory()->create()));

        $this->assertTrue($selection->devices->isEmpty());
        $this->assertNull($selection->device);
    }
}