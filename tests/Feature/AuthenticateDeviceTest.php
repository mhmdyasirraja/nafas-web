<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticateDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('device.auth')->get('/api/_test/ping', fn (Request $request) => response()->json([
            'device_id' => $request->attributes->get('device')->id,
        ]));
    }

    /** @return array{0: Device, 1: string} */
    private function deviceWithToken(): array
    {
        [$plain, $hash] = Device::generateToken();

        return [Device::factory()->create(['token_hash' => $hash]), $plain];
    }

    public function test_a_valid_token_identifies_the_device(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->withToken($token)->getJson('/api/_test/ping')
            ->assertOk()
            ->assertJsonPath('device_id', $device->id);
    }

    public function test_each_token_identifies_only_its_own_device(): void
    {
        [$a, $tokenA] = $this->deviceWithToken();
        [$b, $tokenB] = $this->deviceWithToken();

        $this->withToken($tokenB)->getJson('/api/_test/ping')->assertJsonPath('device_id', $b->id);
        $this->withToken($tokenA)->getJson('/api/_test/ping')->assertJsonPath('device_id', $a->id);
    }

    public function test_missing_wrong_and_unknown_tokens_get_the_same_401(): void
    {
        $this->deviceWithToken();

        $missing = $this->getJson('/api/_test/ping')->assertUnauthorized();
        $wrong = $this->withToken('token-yang-salah')->getJson('/api/_test/ping')->assertUnauthorized();

        $this->assertSame($missing->json(), $wrong->json());
    }

    public function test_a_non_bearer_scheme_is_rejected(): void
    {
        [, $token] = $this->deviceWithToken();

        $this->withHeaders(['Authorization' => 'Basic '.$token])->getJson('/api/_test/ping')->assertUnauthorized();
    }

    public function test_the_stored_hash_is_not_a_valid_token(): void
    {
        [$device] = $this->deviceWithToken();

        $this->withToken($device->token_hash)->getJson('/api/_test/ping')->assertUnauthorized();
    }

    public function test_a_401_is_json_even_without_an_accept_header(): void
    {
        $response = $this->get('/api/_test/ping')->assertUnauthorized();

        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
    }
}