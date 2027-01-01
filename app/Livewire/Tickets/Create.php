<?php

namespace App\Livewire\Tickets;

use App\Models\Ticket;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public string $subject = '';
    public string $description = '';
    public string $priority = 'normal';
    public string $status = Ticket::STATUS_OPEN;
    public string $reporter_name = '';

    public function save()
    {
        $validated = $this->validate([
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', 'string', 'in:low,normal,high'],
            'status' => ['required', 'string', 'in:open,in_progress,fixed'],
            'reporter_name' => ['nullable', 'string', 'max:255'],
        ]);

        $ticket = Ticket::create([
            'source' => 'manual',
            'subject' => trim($validated['subject']),
            'description' => trim($validated['description']),
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'reporter_name' => $validated['reporter_name'] !== '' ? trim($validated['reporter_name']) : null,
        ]);

        return redirect()->route('tickets.show', $ticket);
    }

    public function render()
    {
        return view('livewire.tickets.create');
    }
}
