<?php

namespace Tests\Feature\Api;

use App\Models\Device;
use App\Models\SensorReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingIngestTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Device, 1: string} */
    private function deviceWithToken(array $attrs = []): array
    {
        [$plain, $hash] = Device::generateToken();

        $device = Device::factory()->create(array_merge([
            'token_hash' => $hash,
            'warning_ppm' => 18,
            'danger_ppm' => 35,
            'config_version' => 1,
        ], $attrs));

        return [$device, $plain];
    }

    private function send(string $token, array $payload)
    {
        return $this->withToken($token)->postJson('/api/v1/readings', $payload);
    }

    private function okPayload(Device $device, array $override = []): array
    {
        return array_merge([
            'kode_perangkat' => $device->device_code,
            'sensor_status' => 'ok',
            'nilai_adc' => 450,
            'kadar_co_ppm' => 12.5,
            'config_version' => 1,
        ], $override);
    }

    public function test_tanpa_token_ditolak_401_dan_tidak_menyimpan(): void
    {
        $this->postJson('/api/v1/readings', ['sensor_status' => 'ok'])->assertStatus(401);

        $this->assertSame(0, SensorReading::count());
    }

    public function test_pembacaan_valid_tersimpan_dan_memperbarui_perangkat(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->send($token, $this->okPayload($device))
            ->assertStatus(201)
            ->assertJsonStructure(['server_time']);

        $reading = SensorReading::firstOrFail();
        $this->assertSame($device->id, $reading->device_id);
        $this->assertEquals(12.5, (float) $reading->co_ppm);
        $this->assertSame('aman', $reading->getRawOriginal('status_level'));
        $this->assertSame('ok', $reading->getRawOriginal('sensor_status'));

        $this->assertNotNull($device->fresh()->last_seen_at);
    }

    public function test_status_dihitung_server_bukan_dipercaya_dari_alat(): void
    {
        [$device, $token] = $this->deviceWithToken();

        // Alat mengaku "aman" padahal 50 ppm.
        $this->send($token, $this->okPayload($device, [
            'kadar_co_ppm' => 50,
            'status_level' => 'aman',
        ]))->assertStatus(201);

        $this->assertSame('bahaya', SensorReading::firstOrFail()->getRawOriginal('status_level'));
    }

    public function test_batas_ambang_mengikuti_ut_06(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $cases = [
            [17, 'aman'],
            [18, 'waspada'],
            [35, 'waspada'],
            [36, 'bahaya'],
        ];

        foreach ($cases as [$ppm, $expected]) {
            $this->send($token, $this->okPayload($device, ['kadar_co_ppm' => $ppm]))->assertStatus(201);

            $this->assertSame(
                $expected,
                SensorReading::latest('id')->firstOrFail()->getRawOriginal('status_level'),
                "ppm {$ppm} seharusnya {$expected}"
            );
        }
    }

    public function test_level_dihitung_dari_nilai_yang_sama_dengan_yang_disimpan(): void
    {
        [$device, $token] = $this->deviceWithToken();

        // Kolom co_ppm hanya 2 desimal: 35.004 tersimpan 35.00, jadi levelnya harus waspada.
        $this->send($token, $this->okPayload($device, ['kadar_co_ppm' => 35.004]))->assertStatus(201);

        $reading = SensorReading::firstOrFail();
        $this->assertEquals(35.00, (float) $reading->co_ppm);
        $this->assertSame('waspada', $reading->getRawOriginal('status_level'));
    }

    public function test_sensor_error_menyimpan_null_bukan_nol(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->send($token, [
            'kode_perangkat' => $device->device_code,
            'sensor_status' => 'error',
        ])->assertStatus(201);

        $reading = SensorReading::firstOrFail();
        $this->assertNull($reading->co_ppm);
        $this->assertNull($reading->getRawOriginal('status_level'));
        $this->assertSame('error', $reading->getRawOriginal('sensor_status'));
    }

    public function test_sensor_ok_tanpa_ppm_ditolak(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->send($token, [
            'kode_perangkat' => $device->device_code,
            'sensor_status' => 'ok',
        ])->assertStatus(422)->assertJsonValidationErrors(['nilai_adc', 'kadar_co_ppm']);

        $this->assertSame(0, SensorReading::count());
    }

    public function test_nilai_di_luar_rentang_ditolak(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->send($token, $this->okPayload($device, ['kadar_co_ppm' => -1]))->assertStatus(422);
        $this->send($token, $this->okPayload($device, ['kadar_co_ppm' => 10001]))->assertStatus(422);
        $this->send($token, $this->okPayload($device, ['nilai_adc' => 4096]))->assertStatus(422);

        $this->assertSame(0, SensorReading::count());
    }

    public function test_kode_perangkat_harus_cocok_dengan_token(): void
    {
        [, $tokenA] = $this->deviceWithToken();
        [$deviceB] = $this->deviceWithToken();

        // Token perangkat A mencoba menulis atas nama perangkat B.
        $this->send($tokenA, $this->okPayload($deviceB))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['kode_perangkat']);

        $this->assertSame(0, SensorReading::where('device_id', $deviceB->id)->count());
        $this->assertNull($deviceB->fresh()->last_seen_at);
    }

    public function test_status_level_tak_dikenal_dari_alat_tidak_membuang_pembacaan(): void
    {
        [$device, $token] = $this->deviceWithToken();

        $this->send($token, $this->okPayload($device, ['status_level' => 'Bahaya!']))
            ->assertStatus(201);

        $this->assertSame(1, SensorReading::count());
    }

    public function test_config_dikirim_bila_versi_tidak_dilaporkan_atau_beda(): void
    {
        [$device, $token] = $this->deviceWithToken(['config_version' => 3]);

        $tanpaVersi = $this->okPayload($device);
        unset($tanpaVersi['config_version']);

        $this->send($token, $tanpaVersi)
            ->assertStatus(201)
            ->assertJsonPath('config.config_version', 3);

        $this->send($token, $this->okPayload($device, ['config_version' => 2]))
            ->assertStatus(201)
            ->assertJsonPath('config.config_version', 3);
    }

    public function test_config_tidak_dikirim_bila_versi_sama(): void
    {
        [$device, $token] = $this->deviceWithToken(['config_version' => 3]);

        $this->send($token, $this->okPayload($device, ['config_version' => 3]))
            ->assertStatus(201)
            ->assertJsonMissingPath('config');
    }

    public function test_validasi_gagal_tetap_json_tanpa_header_accept(): void
    {
        [, $token] = $this->deviceWithToken();

        // ESP32 (HTTPClient) mungkin tidak mengirim Accept; $this->call() tidak menambahkannya.
        $response = $this->call('POST', '/api/v1/readings', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], '{}');

        $response->assertStatus(422);
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
    }
}