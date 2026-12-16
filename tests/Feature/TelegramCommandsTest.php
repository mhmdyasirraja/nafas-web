<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TelegramCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_chats_command_lists_each_chat_once(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [
            ['update_id' => 1, 'message' => ['chat' => ['id' => 111, 'type' => 'private', 'first_name' => 'Budi']]],
            ['update_id' => 2, 'message' => ['chat' => ['id' => 111, 'type' => 'private', 'first_name' => 'Budi']]],
            ['update_id' => 3, 'my_chat_member' => ['chat' => ['id' => -1001234, 'type' => 'supergroup', 'title' => 'Keluarga']]],
        ]])]);

        $this->artisan('nafas:telegram-chats')
            ->expectsOutputToContain('111   private   Budi')
            ->expectsOutputToContain('-1001234   supergroup   Keluarga')
            ->assertExitCode(0);
    }

    public function test_chats_command_explains_how_to_start_when_empty(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $this->artisan('nafas:telegram-chats')
            ->expectsOutputToContain('tekan Start')
            ->assertExitCode(0);
    }

    public function test_chats_command_fails_clearly_without_token(): void
    {
        config(['services.telegram.bot_token' => null]);

        $this->artisan('nafas:telegram-chats')
            ->expectsOutputToContain('TELEGRAM_BOT_TOKEN')
            ->assertExitCode(1);
    }

        public function test_test_command_sends_to_the_device_chat(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $device = Device::factory()->create(['telegram_chat_id' => '-1001234567']);

        $this->artisan('nafas:telegram-test', ['device' => $device->id])->assertExitCode(0);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendMessage')
            && $request['chat_id'] === '-1001234567'
            && str_contains($request['text'], $device->name));
    }

    public function test_test_command_shows_the_telegram_error(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET']);
        Http::fake(['api.telegram.org/*' => Http::response(
            ['ok' => false, 'description' => 'Bad Request: chat not found'], 400
        )]);
        $device = Device::factory()->create(['telegram_chat_id' => '999']);

        $this->artisan('nafas:telegram-test', ['device' => $device->id])
            ->expectsOutputToContain('chat not found')
            ->assertExitCode(1);
    }

    public function test_test_command_needs_a_chat_id_and_sends_nothing_without_one(): void
    {
        config(['services.telegram.bot_token' => '123456:SECRET']);
        Http::fake();
        $device = Device::factory()->create(['telegram_chat_id' => null]);

        $this->artisan('nafas:telegram-test', ['device' => $device->id])
            ->expectsOutputToContain('belum punya Telegram chat ID')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }
}