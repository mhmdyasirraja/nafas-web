<?php

namespace Tests\Feature;

use App\Jobs\SendAlertNotification;
use App\Models\AlertNotification;
use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use App\Enums\AlertLevel;

class SendAlertNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => '123456:SECRET']);
    }

    private function pending(array $device = []): AlertNotification
    {
        $device = Device::factory()->create(array_merge(['telegram_chat_id' => '-1001234567'], $device));

        return $device->notifications()->create([
            'level' => 'bahaya', 'channel' => 'telegram', 'message' => 'Pesan uji', 'status' => 'pending',
        ]);
    }

    public function test_it_sends_the_message_and_marks_the_notification_sent(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $notification = $this->pending();

        SendAlertNotification::dispatchSync($notification->id);

        Http::assertSent(fn ($request) => $request['chat_id'] === '-1001234567' && $request['text'] === 'Pesan uji');
        $notification->refresh();
        $this->assertSame('sent', $notification->status);
        $this->assertNotNull($notification->sent_at);
        $this->assertNull($notification->error);
    }

    public function test_a_telegram_rejection_marks_it_failed_with_the_reason(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(
            ['ok' => false, 'description' => 'Bad Request: chat not found'], 400
        )]);
        $notification = $this->pending();

        SendAlertNotification::dispatchSync($notification->id);

        $notification->refresh();
        $this->assertSame('failed', $notification->status);
        $this->assertStringContainsString('chat not found', $notification->error);
        $this->assertNull($notification->sent_at);
    }

    public function test_a_connection_error_is_stored_without_the_token(): void
    {
        Http::fake(fn () => throw new ConnectionException(
            'cURL error 28: timeout (https://api.telegram.org/bot123456:SECRET/sendMessage)'
        ));
        $notification = $this->pending();

        SendAlertNotification::dispatchSync($notification->id);

        $notification->refresh();
        $this->assertSame('failed', $notification->status);
        $this->assertStringNotContainsString('SECRET', $notification->error);
    }

    public function test_running_the_job_twice_sends_only_once(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        $notification = $this->pending();

        SendAlertNotification::dispatchSync($notification->id);
        SendAlertNotification::dispatchSync($notification->id);

        Http::assertSentCount(1);
    }

    public function test_a_missing_notification_is_ignored(): void
    {
        Http::fake();

        SendAlertNotification::dispatchSync(999999);

        Http::assertNothingSent();
    }

    public function test_a_device_without_chat_id_fails_without_calling_telegram(): void
    {
        Http::fake();
        $notification = $this->pending(['telegram_chat_id' => null]);

        SendAlertNotification::dispatchSync($notification->id);

        Http::assertNothingSent();
        $this->assertSame('failed', $notification->fresh()->status);
    }

        public function test_a_successful_send_leaves_an_activity_event(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        $notification = $this->pending();

        SendAlertNotification::dispatchSync($notification->id);

        $event = $notification->device->events()->where('type', 'telegram_sent')->first();
        $this->assertNotNull($event);
        $this->assertSame('Telegram terkirim · Bahaya', $event->message);
        $this->assertSame(AlertLevel::Bahaya, $event->level);
    }

    public function test_a_failed_send_leaves_a_failure_event_without_the_reason(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(
            ['ok' => false, 'description' => 'Bad Request: chat not found'], 400
        )]);
        $notification = $this->pending();

        SendAlertNotification::dispatchSync($notification->id);

        $event = $notification->device->events()->where('type', 'telegram_failed')->first();
        $this->assertNotNull($event);
        $this->assertSame('Telegram gagal terkirim · Bahaya', $event->message);
        $this->assertStringNotContainsString('chat not found', $event->message);
    }

    public function test_running_twice_leaves_a_single_event(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        $notification = $this->pending();

        SendAlertNotification::dispatchSync($notification->id);
        SendAlertNotification::dispatchSync($notification->id);

        $this->assertSame(1, $notification->device->events()->where('type', 'telegram_sent')->count());
    }
}