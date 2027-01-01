<?php

namespace App\Livewire\Tickets;

use App\Models\Ticket;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    public Ticket $ticket;

    public string $subject = '';
    public string $description = '';
    public string $priority = 'normal';
    public string $status = Ticket::STATUS_OPEN;
    public string $reporter_name = '';

    public function mount(Ticket $ticket): void
    {
        $this->ticket = $ticket;
        $this->subject = $ticket->subject;
        $this->description = $ticket->description;
        $this->priority = $ticket->priority ?? 'normal';
        $this->status = $ticket->status;
        $this->reporter_name = (string) ($ticket->reporter_name ?? '');
    }

    public function save()
    {
        $validated = $this->validate([
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', 'string', 'in:low,normal,high'],
            'status' => ['required', 'string', 'in:open,in_progress,fixed,merged'],
            'reporter_name' => ['nullable', 'string', 'max:255'],
        ]);

        $this->ticket->update([
            'subject' => trim($validated['subject']),
            'description' => trim($validated['description']),
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'reporter_name' => $validated['reporter_name'] !== '' ? trim($validated['reporter_name']) : null,
        ]);

        return redirect()->route('tickets.show', $this->ticket);
    }

    public function render()
    {
        return view('livewire.tickets.edit');
    }
}
