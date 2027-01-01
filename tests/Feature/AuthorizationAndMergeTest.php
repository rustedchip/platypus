<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\TelegramContact;
use App\Models\Ticket;
use App\Models\TelegramMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AuthorizationAndMergeTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthorized_chat_is_ignored_when_auth_required(): void
    {
        Setting::set('telegram.auth_required', '1');
        Setting::set('telegram.auto_reply_enabled', '0');

        $payload = [
            'update_id' => 9101,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 500, 'first_name' => 'Eve'],
                'chat' => ['id' => 500, 'type' => 'private'],
                'date' => 1710000000,
                'text' => 'Hello',
            ],
        ];

        $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('telegram_messages', 0);
        $this->assertDatabaseHas('telegram_contacts', ['chat_id' => '500', 'status' => 'pending']);
    }

    public function test_allowed_chat_creates_ticket_when_auth_required(): void
    {
        Setting::set('telegram.auth_required', '1');
        Setting::set('telegram.auto_reply_enabled', '0');
        TelegramContact::create(['chat_id' => '501', 'status' => TelegramContact::STATUS_ALLOWED, 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $payload = [
            'update_id' => 9102,
            'message' => [
                'message_id' => 2,
                'from' => ['id' => 501, 'first_name' => 'Bob'],
                'chat' => ['id' => 501, 'type' => 'private'],
                'date' => 1710000000,
                'text' => 'Help',
            ],
        ];

        $this->postJson('/api/webhooks/telegram', $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'test-secret',
        ])->assertOk();

        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_merge_moves_messages_and_marks_source_merged(): void
    {
        $user = User::factory()->create();
        $target = Ticket::create(['source' => 'telegram', 'subject' => 'A', 'description' => 'First', 'status' => Ticket::STATUS_OPEN, 'reporter_chat_id' => '1']);
        $source = Ticket::create(['source' => 'telegram', 'subject' => 'B', 'description' => 'Second', 'status' => Ticket::STATUS_OPEN, 'reporter_chat_id' => '1']);
        TelegramMessage::create(['ticket_id' => $target->id, 'update_id' => 1, 'chat_id' => '1', 'type' => 'text', 'body' => 'First', 'payload' => []]);
        TelegramMessage::create(['ticket_id' => $source->id, 'update_id' => 2, 'chat_id' => '1', 'type' => 'text', 'body' => 'Second', 'payload' => []]);

        $this->actingAs($user);
        Livewire::test(\App\Livewire\Tickets\Show::class, ['ticket' => $target])
            ->set('mergeTicketId', (string) $source->id)
            ->call('mergeSelected')
            ->assertHasNoErrors();

        $source->refresh();
        $this->assertSame(Ticket::STATUS_MERGED, $source->status);
        $this->assertSame($target->id, $source->merged_into_ticket_id);
        $this->assertSame(2, TelegramMessage::where('ticket_id', $target->id)->count());
    }

    public function test_fix_sends_telegram_message_with_original_and_fixed_note(): void
    {
        config()->set('services.telegram.auto_reply', false);
        Setting::set('telegram.fixed_reply_enabled', '1');
        Setting::set('telegram.fixed_reply_message', 'It has been fixed.');
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200)]);

        $user = User::factory()->create();
        $ticket = Ticket::create(['source' => 'telegram', 'subject' => 'A', 'description' => 'Printer broken', 'status' => Ticket::STATUS_OPEN, 'reporter_chat_id' => '777']);
        TelegramMessage::create(['ticket_id' => $ticket->id, 'update_id' => 99, 'chat_id' => '777', 'type' => 'text', 'body' => 'Printer broken', 'payload' => []]);

        $this->actingAs($user);
        Livewire::test(\App\Livewire\Tickets\Show::class, ['ticket' => $ticket])->call('markFixed');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/sendMessage')
                && $request['chat_id'] == '777'
                && str_contains($request['text'], 'Printer broken')
                && str_contains($request['text'], 'It has been fixed.');
        });
    }
}
