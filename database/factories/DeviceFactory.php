<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Device> */
class DeviceFactory extends Factory
{
    public function definition(): array
    {
        [, $tokenHash] = Device::generateToken();

        return [
            'user_id' => User::factory(),
            'device_code' => 'CO-' . fake()->unique()->numerify('####'),
            'name' => 'Perangkat ' . fake()->unique()->numerify('###'),
            'token_hash' => $tokenHash,
        ];
    }
}