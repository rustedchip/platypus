<?php

namespace App\Livewire\Tickets;

use App\Models\Ticket;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'all';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Ticket::query()
            ->where('status', '!=', Ticket::STATUS_MERGED)
            ->latest();

        if ($this->status !== 'all') {
            $query->where('status', $this->status);
        }

        if (trim($this->search) !== '') {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('subject', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%")
                    ->orWhere('reporter_name', 'like', "%{$s}%")
                    ->orWhere('reporter_username', 'like', "%{$s}%")
                    ->orWhere('reporter_chat_id', 'like', "%{$s}%");
            });
        }

        return view('livewire.tickets.index', [
            'tickets' => $query->paginate(15),
        ]);
    }
}
