<?php

namespace Tests\Feature;

use App\Models\BillingReport;
use App\Models\Ticket;
use App\Models\TicketTimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketCrudAndBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_excludes_merged_and_merged_page_shows_them(): void
    {
        $user = User::factory()->create();
        $open = Ticket::create(['source' => 'manual', 'subject' => 'Open one', 'description' => 'd', 'status' => Ticket::STATUS_OPEN]);
        $merged = Ticket::create(['source' => 'manual', 'subject' => 'Merged one', 'description' => 'd', 'status' => Ticket::STATUS_MERGED, 'merged_into_ticket_id' => $open->id, 'merged_at' => now()]);

        $this->actingAs($user);
        $this->get('/tickets')->assertOk()->assertSee('Open one')->assertDontSee('Merged one');
        $this->get('/tickets/merged')->assertOk()->assertSee('Merged one')->assertSee('Open one');
    }

    public function test_user_can_create_edit_and_delete_manual_ticket(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(\App\Livewire\Tickets\Create::class)
            ->set('subject', 'Manual issue')
            ->set('description', 'Needs fixing')
            ->set('priority', 'high')
            ->set('status', Ticket::STATUS_OPEN)
            ->set('reporter_name', 'Bob')
            ->call('save')
            ->assertRedirect();

        $ticket = Ticket::where('subject', 'Manual issue')->firstOrFail();
        $this->assertSame('manual', $ticket->source);
        $this->assertNull($ticket->reporter_chat_id);

        Livewire::test(\App\Livewire\Tickets\Edit::class, ['ticket' => $ticket])
            ->set('subject', 'Manual issue updated')
            ->set('description', 'Needs fixing now')
            ->set('status', Ticket::STATUS_IN_PROGRESS)
            ->call('save')
            ->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame('Manual issue updated', $ticket->subject);
        $this->assertSame(Ticket::STATUS_IN_PROGRESS, $ticket->status);

        Livewire::test(\App\Livewire\Tickets\Show::class, ['ticket' => $ticket])
            ->call('deleteTicket')
            ->assertRedirect(route('tickets.index'));

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }

    public function test_user_can_add_time_entry_and_mark_billing_paid(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::create(['source' => 'manual', 'subject' => 'Bill me', 'description' => 'd', 'status' => Ticket::STATUS_OPEN, 'reporter_name' => 'Client A']);
        $this->actingAs($user);

        Livewire::test(\App\Livewire\Tickets\Show::class, ['ticket' => $ticket])
            ->set('worked_at', '2027-01-01')
            ->set('hours', '1.50')
            ->set('hourly_rate', '100.00')
            ->set('time_description', 'Diagnosis')
            ->call('addTimeEntry');

        $entry = TicketTimeEntry::firstOrFail();
        $this->assertNull($entry->billing_report_id);

        $this->get('/billing?from=2026-12-01&to=2027-01-31')
            ->assertOk()
            ->assertSee('Bill me')
            ->assertSee('Client A')
            ->assertSee('1.50');

        Livewire::test(\App\Livewire\Billing\Index::class)
            ->set('from', '2026-12-01')
            ->set('to', '2027-01-31')
            ->call('markReporterPaid', 'name:client a');

        $report = BillingReport::firstOrFail();
        $this->assertSame('paid', $report->status);
        $this->assertSame('1.50', $report->total_hours);
        $this->assertSame('150.00', $report->total_amount);
        $this->assertSame('Client A', $report->reporter_name);

        $entry->refresh();
        $this->assertSame($report->id, $entry->billing_report_id);

        $this->get('/billing?from=2026-12-01&to=2027-01-31&view=unbilled')
            ->assertOk()
            ->assertDontSee('Diagnosis')
            ->assertSee('No unbilled time entries for this filter.');
        $this->get('/billing?from=2026-12-01&to=2027-01-31&view=paid')
            ->assertOk()
            ->assertSee('Client A')
            ->assertSee('paid');
    }
}
