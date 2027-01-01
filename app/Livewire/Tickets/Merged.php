<?php

namespace App\Livewire\Tickets;

use App\Models\Ticket;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Merged extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Ticket::query()
            ->with('mergedInto')
            ->where('status', Ticket::STATUS_MERGED)
            ->latest();

        if (trim($this->search) !== '') {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('subject', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%")
                    ->orWhere('reporter_name', 'like', "%{$s}%")
                    ->orWhere('reporter_username', 'like', "%{$s}%");
            });
        }

        return view('livewire.tickets.merged', [
            'tickets' => $query->paginate(15),
        ]);
    }
}
