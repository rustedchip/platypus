<?php

namespace App\Livewire\Tickets;

use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketTimeEntry;
use App\Services\Telegram\TelegramClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Ticket $ticket;

    public string $commentBody = '';
    public string $mergeTicketId = '';

    public string $hours = '';
    public string $worked_at = '';
    public string $hourly_rate = '';
    public string $time_description = '';

    public function mount(Ticket $ticket): void
    {
        $this->worked_at = now()->timezone(config('app.display_timezone'))->toDateString();
        $this->loadTicket($ticket);
    }

    public function addComment(): void
    {
        $validated = $this->validate([
            'commentBody' => ['required', 'string', 'max:5000'],
        ]);

        $this->ticket->comments()->create([
            'user_id' => Auth::id(),
            'body' => trim($validated['commentBody']),
        ]);

        $this->commentBody = '';
        $this->loadTicket($this->ticket);
    }

    public function markInProgress(): void
    {
        $this->ticket->markInProgress();
        $this->loadTicket($this->ticket->fresh());
    }

    public function markFixed(TelegramClient $telegram): void
    {
        if ($this->ticket->status === Ticket::STATUS_FIXED) {
            return;
        }

        $this->ticket->markFixed(Auth::id());
        $this->ticket->refresh();
        $this->loadTicket($this->ticket);

        $this->sendFixedReply($telegram, $this->ticket);
        session()->flash('ticket_notice', 'Ticket marked as fixed.');
    }

    public function reopen(): void
    {
        $this->ticket->markOpen();
        $this->loadTicket($this->ticket->fresh());
    }

    public function mergeSelected(): void
    {
        $this->validate([
            'mergeTicketId' => ['required', 'integer', 'different:ticket.id'],
        ]);

        $source = Ticket::query()->with('messages')->find((int) $this->mergeTicketId);
        $target = $this->ticket->fresh();

        if (! $source || $source->id === $target->id) {
            $this->addError('mergeTicketId', 'Invalid ticket.');
            return;
        }
        if ($source->status === Ticket::STATUS_MERGED) {
            $this->addError('mergeTicketId', 'That ticket is already merged.');
            return;
        }
        if ($target->status === Ticket::STATUS_MERGED) {
            $this->addError('mergeTicketId', 'Cannot merge into a merged ticket.');
            return;
        }

        DB::transaction(function () use ($source, $target) {
            $source->messages()->update(['ticket_id' => $target->id]);
            $source->timeEntries()->update(['ticket_id' => $target->id]);
            $source->attachments()->update(['ticket_id' => $target->id]);

            $mergedNote = "Merged ticket #{$source->id} into #{$target->id}.\n\n--- Ticket #{$source->id} ---\n{$source->description}";
            $target->update([
                'description' => rtrim((string) $target->description) . "\n\n" . $mergedNote,
            ]);

            $source->comments()->create([
                'user_id' => Auth::id(),
                'body' => "Merged into ticket #{$target->id}.",
            ]);
            $target->comments()->create([
                'user_id' => Auth::id(),
                'body' => "Merged ticket #{$source->id} ({$source->subject}) into this ticket.",
            ]);

            $source->update([
                'status' => Ticket::STATUS_MERGED,
                'merged_into_ticket_id' => $target->id,
                'merged_at' => now(),
                'fixed_at' => $source->fixed_at ?? now(),
                'fixed_by' => $source->fixed_by ?? Auth::id(),
            ]);
        });

        $this->mergeTicketId = '';
        $this->loadTicket($target->fresh());
        session()->flash('ticket_notice', 'Tickets merged.');
    }

    public function addTimeEntry(): void
    {
        $validated = $this->validate([
            'worked_at' => ['required', 'date'],
            'hours' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'time_description' => ['nullable', 'string', 'max:255'],
        ]);

        $this->ticket->timeEntries()->create([
            'user_id' => Auth::id(),
            'worked_at' => $validated['worked_at'],
            'hours' => $validated['hours'],
            'hourly_rate' => $validated['hourly_rate'] !== null && $validated['hourly_rate'] !== '' ? $validated['hourly_rate'] : null,
            'description' => $validated['time_description'] !== '' ? trim($validated['time_description']) : null,
        ]);

        $this->hours = '';
        $this->time_description = '';
        $this->loadTicket($this->ticket->fresh());
        session()->flash('ticket_notice', 'Time entry added.');
    }

    public function deleteTimeEntry(int $entryId): void
    {
        $entry = TicketTimeEntry::query()->where('ticket_id', $this->ticket->id)->findOrFail($entryId);
        if ($entry->billing_report_id) {
            session()->flash('ticket_notice', 'Paid/billed time entries cannot be deleted.');
            return;
        }
        $entry->delete();
        $this->loadTicket($this->ticket->fresh());
    }

    public function deleteTicket()
    {
        $ticketId = $this->ticket->id;
        $this->ticket->delete();
        session()->flash('ticket_notice', "Ticket #{$ticketId} deleted.");
        return redirect()->route('tickets.index');
    }

    private function sendFixedReply(TelegramClient $telegram, Ticket $ticket): void
    {
        $enabled = Setting::bool('telegram.fixed_reply_enabled', true);
        if (! $enabled) {
            return;
        }

        $chatId = (string) $ticket->reporter_chat_id;
        if ($chatId === '' || $chatId === 'unknown') {
            return;
        }

        $messages = $ticket->messages()->whereNotNull('body')->orderBy('message_at')->orderBy('id')->pluck('body')->filter()->values();
        $body = $messages->isNotEmpty() ? $messages->implode("\n\n---\n\n") : (string) $ticket->description;
        $body = trim($body);
        if (mb_strlen($body) > 2500) {
            $body = mb_substr($body, 0, 2500) . "\n…";
        }

        $ending = trim((string) Setting::get('telegram.fixed_reply_message', 'It has been fixed. ✅'));
        $text = "Your report:\n" . $body;
        if ($ending !== '') {
            $text .= "\n\n" . $ending;
        }

        $text = mb_substr($text, 0, 4096);
        $telegram->sendMessage($chatId, $text);
    }

    private function loadTicket(Ticket $ticket): void
    {
        $this->ticket = $ticket->load([
            'messages' => fn ($q) => $q->orderBy('message_at')->orderBy('id'),
            'comments.user',
            'fixer',
            'mergedInto',
            'mergedTickets',
            'timeEntries.user',
            'attachments',
        ]);
    }

    public function render()
    {
        $mergeCandidates = Ticket::query()
            ->where('id', '!=', $this->ticket->id)
            ->whereNull('merged_into_ticket_id')
            ->whereIn('status', [Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS])
            ->when($this->ticket->reporter_chat_id, fn ($q) => $q->where('reporter_chat_id', $this->ticket->reporter_chat_id))
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $totalHours = (float) $this->ticket->timeEntries->sum('hours');
        $unbilledHours = (float) $this->ticket->timeEntries->whereNull('billing_report_id')->sum('hours');
        $totalAmount = (float) $this->ticket->timeEntries->reduce(function ($carry, $entry) {
            $amount = $entry->amount;
            return $amount === null ? $carry : $carry + $amount;
        }, 0.0);

        return view('livewire.tickets.show', [
            'mergeCandidates' => $mergeCandidates,
            'totalHours' => $totalHours,
            'unbilledHours' => $unbilledHours,
            'totalAmount' => $totalAmount,
        ]);
    }
}
