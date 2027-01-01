<?php

namespace App\Livewire\Billing;

use App\Models\BillingReport;
use App\Models\Ticket;
use App\Models\TicketTimeEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $ticket_id = '';

    #[Url]
    public string $reporter = '';

    #[Url]
    public string $view = 'unbilled'; // unbilled|paid

    public function mount(): void
    {
        if ($this->from === '') {
            $this->from = now()->timezone(config('app.display_timezone'))->startOfMonth()->toDateString();
        }
        if ($this->to === '') {
            $this->to = now()->timezone(config('app.display_timezone'))->toDateString();
        }
    }

    public function markReporterPaid(string $reporterKey): void
    {
        $entries = $this->baseUnbilledQuery()
            ->get()
            ->filter(fn ($e) => $this->reporterKeyFor($e->ticket) === $reporterKey)
            ->values();

        if ($entries->isEmpty()) {
            session()->flash('billing_notice', 'No unbilled entries found for this client.');
            return;
        }

        $firstTicket = $entries->first()?->ticket;
        [$chatId, $username, $name, $label] = $this->reporterMeta($firstTicket);

        DB::transaction(function () use ($entries, $reporterKey, $chatId, $username, $name, $label) {
            $totalHours = (float) $entries->sum('hours');
            $totalAmount = (float) $entries->reduce(fn ($c, $e) => $e->amount === null ? $c : $c + $e->amount, 0.0);

            $report = BillingReport::create([
                'reporter_key' => $reporterKey,
                'reporter_label' => $label,
                'reporter_chat_id' => $chatId,
                'reporter_username' => $username,
                'reporter_name' => $name,
                'period_from' => $this->from ?: null,
                'period_to' => $this->to ?: null,
                'total_hours' => $totalHours,
                'total_amount' => $totalAmount,
                'status' => 'paid',
                'created_by' => Auth::id(),
                'paid_at' => now(),
                'notes' => null,
            ]);

            TicketTimeEntry::query()->whereIn('id', $entries->pluck('id'))->update([
                'billing_report_id' => $report->id,
            ]);
        });

        session()->flash('billing_notice', 'Billing report saved as paid. Those entries were removed from unbilled billing.');
    }

    public function render()
    {
        $unbilled = $this->baseUnbilledQuery()->orderByDesc('worked_at')->orderByDesc('id')->limit(500)->get();

        $byReporter = $unbilled->groupBy(fn ($e) => $this->reporterKeyFor($e->ticket))->map(function ($group) {
            $ticket = $group->first()?->ticket;
            [$chatId, $username, $name, $label] = $this->reporterMeta($ticket);
            $hours = (float) $group->sum('hours');
            $amount = (float) $group->reduce(fn ($c, $e) => $e->amount === null ? $c : $c + $e->amount, 0.0);
            $tickets = $group->groupBy('ticket_id')->map(function ($tg) {
                $t = $tg->first()?->ticket;
                return [
                    'ticket' => $t,
                    'hours' => (float) $tg->sum('hours'),
                    'amount' => (float) $tg->reduce(fn ($c, $e) => $e->amount === null ? $c : $c + $e->amount, 0.0),
                    'entries' => $tg->count(),
                ];
            })->values();
            return [
                'key' => $this->reporterKeyFor($ticket),
                'label' => $label,
                'chat_id' => $chatId,
                'username' => $username,
                'name' => $name,
                'hours' => $hours,
                'amount' => $amount,
                'entries' => $group->count(),
                'tickets' => $tickets,
            ];
        })->sortByDesc('hours')->values();

        $paidReports = BillingReport::query()
            ->with('creator')
            ->when($this->reporter !== '', fn ($q) => $q->where('reporter_key', $this->reporter))
            ->when($this->from !== '', fn ($q) => $q->whereDate('paid_at', '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate('paid_at', '<=', $this->to))
            ->orderByDesc('paid_at')
            ->limit(100)
            ->get();

        $tickets = Ticket::query()->orderByDesc('id')->get(['id', 'subject', 'status', 'reporter_name', 'reporter_chat_id', 'reporter_username']);

        $totalHours = (float) $unbilled->sum('hours');
        $totalAmount = (float) $unbilled->reduce(fn ($c, $e) => $e->amount === null ? $c : $c + $e->amount, 0.0);

        return view('livewire.billing.index', [
            'entries' => $unbilled,
            'byReporter' => $byReporter,
            'paidReports' => $paidReports,
            'tickets' => $tickets,
            'totalHours' => $totalHours,
            'totalAmount' => $totalAmount,
        ]);
    }

    private function baseUnbilledQuery()
    {
        $query = TicketTimeEntry::query()
            ->with(['ticket', 'user'])
            ->whereNull('billing_report_id')
            ->whereHas('ticket'); // exclude orphaned

        if ($this->from !== '') {
            $query->whereDate('worked_at', '>=', $this->from);
        }
        if ($this->to !== '') {
            $query->whereDate('worked_at', '<=', $this->to);
        }
        if ($this->ticket_id !== '') {
            $query->where('ticket_id', (int) $this->ticket_id);
        }
        if ($this->reporter !== '') {
            $query->whereHas('ticket', function ($q) {
                $reporter = $this->reporter;
                $q->where(function ($qq) use ($reporter) {
                    $qq->where('reporter_chat_id', $reporter)
                        ->orWhereRaw("('chat:' || reporter_chat_id) = ?", [$reporter])
                        ->orWhereRaw("('name:' || lower(coalesce(reporter_name,''))) = ?", [$reporter])
                        ->orWhereRaw("('ticket:' || id) = ?", [$reporter]);
                });
            });
        }

        return $query;
    }

    private function reporterKeyFor(?Ticket $ticket): string
    {
        if (! $ticket) {
            return 'unknown';
        }
        $chatId = trim((string) ($ticket->reporter_chat_id ?? ''));
        if ($chatId !== '') {
            return 'chat:' . $chatId;
        }
        $name = trim((string) ($ticket->reporter_name ?? ''));
        if ($name !== '') {
            return 'name:' . mb_strtolower($name);
        }
        return 'ticket:' . $ticket->id;
    }

    private function reporterMeta(?Ticket $ticket): array
    {
        $chatId = $ticket ? trim((string) ($ticket->reporter_chat_id ?? '')) : '';
        $username = $ticket ? trim((string) ($ticket->reporter_username ?? '')) : '';
        $name = $ticket ? trim((string) ($ticket->reporter_name ?? '')) : '';

        $label = $name !== '' ? $name : ($username !== '' ? '@' . $username : ($chatId !== '' ? 'Chat ' . $chatId : 'Unknown client'));
        if ($username !== '' && $name !== '') {
            $label = $name . ' (@' . $username . ')';
        }

        return [$chatId ?: null, $username ?: null, $name ?: null, $label];
    }
}
