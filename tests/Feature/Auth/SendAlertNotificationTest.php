<?php

namespace Tests\Feature;

use App\Jobs\SendAlertNotification;
use App\Models\AlertNotification;
use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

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
}