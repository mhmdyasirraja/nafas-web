<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimulateApiCommandTest extends TestCase
{
    private function run_command(array $options = []): \Illuminate\Testing\PendingCommand
    {
        return $this->artisan('dev:simulate-api', array_merge([
            'code' => 'CO-001',
            '--token' => 'abc',
            '--url' => 'http://nafas.test',
            '--interval' => 1,
        ], $options));
    }

    public function test_sends_bearer_token_and_follows_config_from_server(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['server_time' => 'x', 'config' => [
                'config_version' => 7, 'warning_ppm' => 20, 'danger_ppm' => 40,
                'send_interval_seconds' => 5, 'buzzer_max_seconds' => 10,
            ]], 201)
            ->push(['server_time' => 'x'], 201)]);

        $this->run_command(['--ppm' => 38, '--count' => 2])->assertSuccessful();

        $sent = Http::recorded();

        $this->assertCount(2, $sent);

        /** @var Request $first */
        $first = $sent[0][0];
        $second = $sent[1][0];

        $this->assertSame('http://nafas.test/api/v1/readings', $first->url());
        $this->assertSame('Bearer abc', $first->header('Authorization')[0]);

        // Kiriman pertama: ambang bawaan 18/35 dan belum punya config_version.
        $this->assertSame('bahaya', $first->data()['status_level']);
        $this->assertArrayNotHasKey('config_version', $first->data());

        // Kiriman kedua: memakai ambang server 20/40 dan melaporkan versinya.
        $this->assertSame('waspada', $second->data()['status_level']);
        $this->assertSame(7, $second->data()['config_version']);
    }

    public function test_sensor_error_does_not_send_measurements(): void
    {
        Http::fake(['*' => Http::response(['server_time' => 'x'], 201)]);

        $this->run_command(['--sensor' => 'error', '--count' => 1])->assertSuccessful();

        $data = Http::recorded()[0][0]->data();

        $this->assertSame('error', $data['sensor_status']);
        $this->assertArrayNotHasKey('kadar_co_ppm', $data);
        $this->assertArrayNotHasKey('nilai_adc', $data);
        $this->assertArrayNotHasKey('status_level', $data);
    }

    public function test_stops_when_the_token_is_rejected(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->run_command(['--count' => 3])->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_shows_validation_errors(): void
    {
        Http::fake(['*' => Http::response(['errors' => ['kadar_co_ppm' => ['wajib diisi']]], 422)]);

        $this->run_command(['--count' => 3])
            ->expectsOutputToContain('422')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_rejects_an_unknown_sensor_option(): void
    {
        Http::fake();

        $this->run_command(['--sensor' => 'lain', '--count' => 1])->assertFailed();

        Http::assertNothingSent();
    }
}