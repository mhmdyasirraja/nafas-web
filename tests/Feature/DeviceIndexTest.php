<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('devices.index'))->assertRedirect('/login');
    }

    public function test_index_only_lists_own_devices(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Device::factory()->for($user)->create(['name' => 'Mobil Saya']);
        Device::factory()->for($other)->create(['name' => 'Mobil Orang']);

        $this->actingAs($user)
            ->get(route('devices.index'))
            ->assertOk()
            ->assertSee('Mobil Saya')
            ->assertDontSee('Mobil Orang');
    }

    public function test_index_shows_empty_state_when_user_has_no_devices(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('devices.index'))
            ->assertOk()
            ->assertSee('Belum ada perangkat terdaftar.');
    }

    public function test_modal_panel_is_clickable_inside_centering_wrapper(): void
    {
        // Wrapper pemusat memakai pointer-events-none; panel wajib pointer-events-auto,
        // kalau tidak semua klik di dalam modal tembus ke overlay dan menutup modal.
        $this->actingAs(User::factory()->create())
            ->get(route('devices.index'))
            ->assertOk()
            ->assertSee('pointer-events-none', false)
            ->assertSee('pointer-events-auto', false);
    }
}