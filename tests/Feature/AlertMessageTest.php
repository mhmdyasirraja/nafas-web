<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Models\Device;
use App\Support\AlertMessage;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\TestCase;

class AlertMessageTest extends TestCase
{
    private function device(array $attributes = []): Device
    {
        return new Device(array_merge(['name' => 'Nafas CO-01', 'location' => 'Mobil · Kabin depan'], $attributes));
    }

    private function at(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-12-06 10:45:00', 'UTC'); // 17:45 WIB
    }

    public function test_bahaya_message_has_status_ppm_place_time_and_advice(): void
    {
        $message = AlertMessage::for($this->device(), AlertLevel::Bahaya, 85, $this->at());

        $this->assertStringContainsString('nafas. · Bahaya', $message);
        $this->assertStringContainsString('Konsentrasi CO: 85 ppm', $message);
        $this->assertStringContainsString('Lokasi: Mobil · Kabin depan (Nafas CO-01)', $message);
        $this->assertStringContainsString('Waktu: 6 Des 2026, 17:45 WIB', $message);
        $this->assertStringContainsString('Segera menuju udara segar', $message);
    }

    public function test_waspada_message_has_its_own_advice(): void
    {
        $message = AlertMessage::for($this->device(), AlertLevel::Waspada, 25, $this->at());

        $this->assertStringContainsString('nafas. · Waspada', $message);
        $this->assertStringContainsString('Periksa kemungkinan sumber CO', $message);
        $this->assertStringNotContainsString('Segera menuju udara segar', $message);
    }

    public function test_ppm_uses_the_indonesian_decimal_comma(): void
    {
        $message = AlertMessage::for($this->device(), AlertLevel::Waspada, 18.5, $this->at());

        $this->assertStringContainsString('Konsentrasi CO: 18,5 ppm', $message);
    }

    public function test_place_falls_back_to_the_device_name_without_a_location(): void
    {
        $message = AlertMessage::for($this->device(['location' => null]), AlertLevel::Bahaya, 50, $this->at());

        $this->assertStringContainsString('Lokasi: Nafas CO-01', $message);
        $this->assertStringNotContainsString('()', $message);
    }

    public function test_aman_never_produces_a_message(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AlertMessage::for($this->device(), AlertLevel::Aman, 5, $this->at());
    }
}