<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramAutoReplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_auto_reply_for_new_text_message(): void
    {
        config()->set('services.telegram.auto_reply', true);
        config()->set('services.telegram.auto_reply_message', 'Got it!');

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $payload = [
            'update_id' => 7001,
            'message' => [
                'message_id' => 10,
                'from' => ['id' => 555, 'first_name' => 'Sam'],
                'chat' => ['id' => 555, 'type' => 'private'],
                'date' => 1710000000,
                'text' => 'Help me',
            ],
        ];

        $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.telegram.org/bottest-token/sendMessage'
                && $request['chat_id'] == '555'
                && $request['text'] === 'Got it!';
        });
    }

    public function test_it_does_not_send_auto_reply_for_duplicate_update(): void
    {
        config()->set('services.telegram.auto_reply', true);
        config()->set('services.telegram.auto_reply_message', 'Got it!');

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $payload = [
            'update_id' => 7002,
            'message' => [
                'message_id' => 11,
                'from' => ['id' => 556, 'first_name' => 'Sam'],
                'chat' => ['id' => 556, 'type' => 'private'],
                'date' => 1710000000,
                'text' => 'Help me',
            ],
        ];

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'];
        $this->postJson('/api/webhooks/telegram', $payload, $headers)->assertOk();
        $this->postJson('/api/webhooks/telegram', $payload, $headers)->assertOk();

        Http::assertSentCount(1);
    }

    public function test_it_does_not_send_auto_reply_when_disabled(): void
    {
        config()->set('services.telegram.auto_reply', false);

        Http::fake();

        $payload = [
            'update_id' => 7003,
            'message' => [
                'message_id' => 12,
                'from' => ['id' => 557, 'first_name' => 'Sam'],
                'chat' => ['id' => 557, 'type' => 'private'],
                'date' => 1710000000,
                'text' => 'Help me',
            ],
        ];

        $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        Http::assertNothingSent();
    }
}
