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
}