<?php

namespace Tests\Feature;

use App\Models\TelegramMessage;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_requests_with_invalid_secret(): void
    {
        $response = $this->postJson('/api/webhooks/telegram', [
            'update_id' => 1001,
            'message' => ['text' => 'hello'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'wrong']);

        $response->assertStatus(403);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('telegram_messages', 0);
    }

    public function test_it_stores_text_message_and_creates_ticket(): void
    {
        $payload = [
            'update_id' => 1001,
            'message' => [
                'message_id' => 42,
                'from' => [
                    'id' => 111,
                    'first_name' => 'Jane',
                    'last_name' => 'Doe',
                    'username' => 'jane',
                ],
                'chat' => ['id' => 111, 'type' => 'private'],
                'date' => 1710000000,
                'text' => 'Printer is down on 3rd floor',
            ],
        ];

        $response = $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('telegram_messages', 1);

        $ticket = Ticket::first();
        $this->assertSame('telegram', $ticket->source);
        $this->assertSame('open', $ticket->status);
        $this->assertSame('Printer is down on 3rd floor', $ticket->description);
        $this->assertSame('111', $ticket->reporter_chat_id);
        $this->assertSame('jane', $ticket->reporter_username);
        $this->assertSame('Jane Doe', $ticket->reporter_name);
        $this->assertStringContainsString('Printer is down on 3rd floor', $ticket->subject);

        $message = TelegramMessage::first();
        $this->assertSame($ticket->id, $message->ticket_id);
        $this->assertSame(1001, $message->update_id);
        $this->assertSame('Printer is down on 3rd floor', $message->body);
        $this->assertSame('text', $message->type);
        $this->assertSame(111, (int) $message->chat_id);
    }

    public function test_duplicate_update_does_not_create_duplicate_ticket(): void
    {
        $payload = [
            'update_id' => 2002,
            'message' => [
                'message_id' => 55,
                'from' => ['id' => 222, 'first_name' => 'Bob'],
                'chat' => ['id' => 222, 'type' => 'private'],
                'date' => 1710000000,
                'text' => 'Need help',
            ],
        ];

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'];
        $this->postJson('/api/webhooks/telegram', $payload, $headers)->assertOk();
        $this->postJson('/api/webhooks/telegram', $payload, $headers)->assertOk();

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('telegram_messages', 1);
    }

    public function test_photo_message_creates_ticket_and_attachment(): void
    {
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200)]);

        $payload = [
            'update_id' => 3003,
            'message' => [
                'message_id' => 77,
                'from' => ['id' => 333, 'first_name' => 'Ana'],
                'chat' => ['id' => 333, 'type' => 'private'],
                'date' => 1710000000,
                'photo' => [
                    ['file_id' => 'small', 'file_unique_id' => 's', 'file_size' => 100],
                    ['file_id' => 'large', 'file_unique_id' => 'l', 'file_size' => 1000],
                ],
                'caption' => 'Screen is broken',
            ],
        ];

        $response = $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ]);

        $response->assertOk();
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('telegram_messages', 1);
        $this->assertDatabaseCount('ticket_attachments', 1);

        $ticket = Ticket::first();
        $this->assertSame('Screen is broken', $ticket->description);
        $attachment = TicketAttachment::first();
        $this->assertSame($ticket->id, $attachment->ticket_id);
        $this->assertSame('photo', $attachment->type);
        $this->assertSame('large', $attachment->telegram_file_id);
        $this->assertSame('pending', $attachment->status);
    }

    public function test_too_large_file_creates_attachment_and_replies_with_warning(): void
    {
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200)]);

        $payload = [
            'update_id' => 4004,
            'message' => [
                'message_id' => 88,
                'from' => ['id' => 444, 'first_name' => 'Bob'],
                'chat' => ['id' => 444, 'type' => 'private'],
                'date' => 1710000000,
                'video' => [
                    'file_id' => 'bigvid',
                    'file_unique_id' => 'bv',
                    'file_size' => 25 * 1024 * 1024,
                    'mime_type' => 'video/mp4',
                ],
            ],
        ];

        $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        $this->assertDatabaseCount('tickets', 1);
        $attachment = TicketAttachment::first();
        $this->assertSame('too_large', $attachment->status);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/sendMessage')
                && str_contains((string) $request['text'], 'too big');
        });
    }

    public function test_any_document_type_is_supported(): void
    {
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200)]);

        $payload = [
            'update_id' => 5005,
            'message' => [
                'message_id' => 99,
                'from' => ['id' => 555, 'first_name' => 'Eve'],
                'chat' => ['id' => 555, 'type' => 'private'],
                'date' => 1710000000,
                'document' => [
                    'file_id' => 'doc1',
                    'file_unique_id' => 'doc1u',
                    'file_name' => 'report.php',
                    'mime_type' => 'application/x-php',
                    'file_size' => 2048,
                ],
                'caption' => 'Please check this file',
            ],
        ];

        $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        $this->assertDatabaseCount('tickets', 1);
        $attachment = TicketAttachment::first();
        $this->assertSame('pending', $attachment->status);
        $this->assertSame('report.php', $attachment->file_name);
        $this->assertSame('application/x-php', $attachment->mime_type);
    }
}
