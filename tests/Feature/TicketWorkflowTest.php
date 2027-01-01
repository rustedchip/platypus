<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_index_requires_auth(): void
    {
        $this->get('/tickets')->assertRedirect('/login');
    }

    public function test_user_can_view_ticket_and_comment_and_fix(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::create([
            'source' => 'telegram',
            'subject' => 'Telegram from Jane: Printer is down',
            'description' => 'Printer is down',
            'status' => Ticket::STATUS_OPEN,
            'reporter_chat_id' => '111',
            'reporter_name' => 'Jane',
        ]);

        $this->actingAs($user);

        $this->get('/tickets')->assertOk()->assertSee('Printer is down');
        $this->get('/tickets/' . $ticket->id)->assertOk()->assertSee('Printer is down');

        Livewire::test(\App\Livewire\Tickets\Show::class, ['ticket' => $ticket])
            ->set('commentBody', 'Checked the printer queue')
            ->call('addComment')
            ->assertSet('commentBody', '');

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'body' => 'Checked the printer queue',
        ]);

        Livewire::test(\App\Livewire\Tickets\Show::class, ['ticket' => $ticket->fresh()])
            ->call('markFixed');

        $ticket->refresh();
        $this->assertSame(Ticket::STATUS_FIXED, $ticket->status);
        $this->assertSame($user->id, $ticket->fixed_by);
        $this->assertNotNull($ticket->fixed_at);
    }
}
