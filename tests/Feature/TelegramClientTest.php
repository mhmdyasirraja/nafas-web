<?php

namespace Tests\Feature;

use App\Services\TelegramClient;
use App\Services\TelegramException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramClientTest extends TestCase
{
    private function configured(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET']);
    }

    public function test_it_reports_whether_a_token_is_configured(): void
    {
        config(['services.telegram.bot_token' => null]);
        $this->assertFalse((new TelegramClient)->isConfigured());

        $this->configured();
        $this->assertTrue((new TelegramClient)->isConfigured());
    }

    public function test_send_message_posts_chat_id_and_text(): void
    {
        $this->configured();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

        (new TelegramClient)->sendMessage('-1001234567', 'Halo');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendMessage')
            && $request['chat_id'] === '-1001234567'
            && $request['text'] === 'Halo');
    }

    public function test_telegram_error_description_is_surfaced(): void
    {
        $this->configured();
        Http::fake(['api.telegram.org/*' => Http::response(
            ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: chat not found'], 400
        )]);

        $this->expectException(TelegramException::class);
        $this->expectExceptionMessage('chat not found');

        (new TelegramClient)->sendMessage('999', 'Halo');
    }

    public function test_connection_errors_never_leak_the_token(): void
    {
        $this->configured();
        Http::fake(fn () => throw new ConnectionException(
            'cURL error 6: Could not resolve host (https://api.telegram.org/bot123456:SECRET/sendMessage)'
        ));

        try {
            (new TelegramClient)->sendMessage('1', 'Halo');
            $this->fail('Harus melempar TelegramException.');
        } catch (TelegramException $e) {
            $this->assertStringNotContainsString('SECRET', $e->getMessage());
            $this->assertStringContainsString('Tidak bisa terhubung', $e->getMessage());
        }
    }

    public function test_missing_token_fails_without_any_http_call(): void
    {
        config(['services.telegram.bot_token' => null]);
        Http::fake();

        try {
            (new TelegramClient)->sendMessage('1', 'Halo');
            $this->fail('Harus melempar TelegramException.');
        } catch (TelegramException $e) {
            $this->assertStringContainsString('TELEGRAM_BOT_TOKEN', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_get_updates_returns_the_result_list(): void
    {
        $this->configured();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [['update_id' => 1]]])]);

        $this->assertSame([['update_id' => 1]], (new TelegramClient)->getUpdates());
    }
}