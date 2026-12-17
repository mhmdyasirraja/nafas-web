<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Models\AlertNotification;
use App\Models\Device;
use App\Services\AlertDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Factory;
use Tests\TestCase;

class AlertDispatcherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => '123456:SECRET',
            'nafas.alert_cooldown_seconds' => 300,
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
    }

    private function device(array $attributes = []): Device
    {
        return Device::factory()->create(array_merge([
            'telegram_chat_id' => '-1001234567',
            'notify_on_warning' => true,
            'notify_on_danger' => true,
            'location' => 'Mobil · Kabin depan',
        ], $attributes));
    }

    private function handle(Device $device, AlertLevel $level, float $ppm = 50): ?AlertNotification
    {
        return app(AlertDispatcher::class)->handle($device, $level, $ppm, now());
        
    }

        /**
     * Http::fake() yang dipanggil dua kali menumpuk, dan stub pertama yang cocok menang.
     * Test yang butuh respons berbeda dari setUp() harus mulai dari Factory baru.
     */
    private function replaceTelegramFake(mixed $response): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['api.telegram.org/*' => $response]);
    }

    public function test_waspada_is_sent_and_logged(): void
    {
        $device = $this->device();

        $notification = $this->handle($device, AlertLevel::Waspada, 25);

        $this->assertNotNull($notification);
        $notification->refresh();
        $this->assertSame('sent', $notification->status);
        $this->assertNotNull($notification->sent_at);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['chat_id'] === '-1001234567'
            && str_contains($request['text'], 'nafas. · Waspada')
            && str_contains($request['text'], '25 ppm'));
    }

    public function test_bahaya_is_sent_and_logged(): void
    {
        $notification = $this->handle($this->device(), AlertLevel::Bahaya, 85);

        $this->assertSame('sent', $notification->fresh()->status);
        Http::assertSent(fn ($request) => str_contains($request['text'], 'nafas. · Bahaya'));
    }

    public function test_aman_never_sends(): void
    {
        $this->assertNull($this->handle($this->device(), AlertLevel::Aman, 5));

        Http::assertNothingSent();
        $this->assertSame(0, AlertNotification::count());
    }

    public function test_the_warning_toggle_only_affects_waspada(): void
    {
        $device = $this->device(['notify_on_warning' => false]);

        $this->assertNull($this->handle($device, AlertLevel::Waspada, 25));
        $this->assertNotNull($this->handle($device, AlertLevel::Bahaya, 85));
    }

    public function test_the_danger_toggle_only_affects_bahaya(): void
    {
        $device = $this->device(['notify_on_danger' => false]);

        $this->assertNull($this->handle($device, AlertLevel::Bahaya, 85));
        $this->assertNotNull($this->handle($device, AlertLevel::Waspada, 25));
    }

    public function test_nothing_is_sent_without_a_chat_id_or_a_bot_token(): void
    {
        $this->assertNull($this->handle($this->device(['telegram_chat_id' => null]), AlertLevel::Bahaya));

        config(['services.telegram.bot_token' => null]);
        $this->assertNull($this->handle($this->device(), AlertLevel::Bahaya));

        Http::assertNothingSent();
        $this->assertSame(0, AlertNotification::count());
    }

    public function test_the_same_level_is_held_by_the_cooldown_then_allowed_again(): void
    {
        $device = $this->device();

        $this->assertNotNull($this->handle($device, AlertLevel::Waspada, 25));

        $this->travel(1)->minutes();
        $this->assertNull($this->handle($device, AlertLevel::Waspada, 26));

        $this->travel(4)->minutes(); // total 5 menit sejak pesan pertama
        $this->assertNotNull($this->handle($device, AlertLevel::Waspada, 27));

        Http::assertSentCount(2);
    }

    public function test_bahaya_is_not_held_by_the_waspada_cooldown(): void
    {
        $device = $this->device();

        $this->assertNotNull($this->handle($device, AlertLevel::Waspada, 25));
        $this->travel(1)->minutes();
        $this->assertNotNull($this->handle($device, AlertLevel::Bahaya, 85));

        Http::assertSentCount(2);
    }

    public function test_bahaya_that_flickers_back_within_its_own_cooldown_is_held(): void
    {
        // Mencegah spam saat ppm bolak-balik di sekitar ambang. Keputusan: cooldown per level, bukan per perubahan.
        $device = $this->device();

        $this->assertNotNull($this->handle($device, AlertLevel::Bahaya, 85));
        $this->travel(30)->seconds();
        $this->assertNotNull($this->handle($device, AlertLevel::Waspada, 25));
        $this->travel(30)->seconds();
        $this->assertNull($this->handle($device, AlertLevel::Bahaya, 90));
    }

    public function test_a_pending_notification_also_holds_the_cooldown(): void
    {
        $device = $this->device();
        $device->notifications()->create([
            'level' => 'bahaya', 'channel' => 'telegram', 'message' => 'x', 'status' => 'pending',
        ]);

        $this->assertNull($this->handle($device, AlertLevel::Bahaya, 85));
    }

       public function test_a_failed_send_does_not_hold_the_cooldown(): void
    {
        $this->replaceTelegramFake(Http::sequence()
            ->push(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)
            ->push(['ok' => true, 'result' => []]));
        $device = $this->device();

        $first = $this->handle($device, AlertLevel::Bahaya, 85);
        $second = $this->handle($device, AlertLevel::Bahaya, 85);

        $this->assertSame('failed', $first->fresh()->status);
        $this->assertSame('sent', $second->fresh()->status);
    }

    public function test_a_connection_failure_is_logged_without_the_token(): void
    {
        $this->replaceTelegramFake(fn () => throw new ConnectionException(
            'cURL error 7 (https://api.telegram.org/bot123456:SECRET/sendMessage)'
        ));

        $notification = $this->handle($this->device(), AlertLevel::Bahaya, 85);

        $notification->refresh();
        $this->assertSame('failed', $notification->status);
        $this->assertStringNotContainsString('SECRET', $notification->error);
    }

    public function test_cooldown_is_tracked_per_device(): void
    {
        $this->assertNotNull($this->handle($this->device(), AlertLevel::Bahaya, 85));
        $this->assertNotNull($this->handle($this->device(), AlertLevel::Bahaya, 85));
    }
}