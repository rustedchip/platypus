<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">{{ config('app.name', 'Platypus Tickets') }}</p>
        <h1 class="text-3xl font-bold" style="color:#0A1128;">Billing</h1>
        <p class="mt-1 text-sm" style="color:#4b5b75;">Unbilled work by client. Mark a client as paid to save a billing report and remove those entries from unbilled billing.</p>
    </div>

    @if (session('billing_notice'))
        <div class="mb-5 rounded-md p-4 text-sm" style="background:#e6f6ee;border:1px solid #198754;color:#0f6a45;">{{ session('billing_notice') }}</div>
    @endif

    <div class="tv-card p-5 mb-5">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">From</label>
                <input wire:model.live="from" type="date" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">To</label>
                <input wire:model.live="to" type="date" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">Ticket</label>
                <select wire:model.live="ticket_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                    <option value="">All tickets</option>
                    @foreach($tickets as $t)
                        <option value="{{ $t->id }}">#{{ $t->id }} — {{ \Illuminate\Support\Str::limit($t->subject, 45) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">View</label>
                <select wire:model.live="view" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                    <option value="unbilled">Unbilled</option>
                    <option value="paid">Paid reports</option>
                </select>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="tv-card p-6">
            <div class="text-sm font-semibold uppercase tracking-wide" style="color:#5b6b84;">Unbilled hours</div>
            <div class="mt-2 text-3xl font-bold" style="color:#001F54;">{{ number_format($totalHours, 2) }}</div>
        </div>
        <div class="tv-card p-6">
            <div class="text-sm font-semibold uppercase tracking-wide" style="color:#5b6b84;">Unbilled amount</div>
            <div class="mt-2 text-3xl font-bold" style="color:#001F54;">{{ $totalAmount > 0 ? number_format($totalAmount, 2) : '—' }}</div>
        </div>
        <div class="tv-card p-6">
            <div class="text-sm font-semibold uppercase tracking-wide" style="color:#5b6b84;">Unbilled entries</div>
            <div class="mt-2 text-3xl font-bold" style="color:#001F54;">{{ $entries->count() }}</div>
        </div>
    </div>

    @if($view === 'unbilled')
    <div class="space-y-6">
        <div class="tv-card overflow-hidden">
            <div class="px-6 py-4 border-b" style="border-color:#d8dde6;">
                <h2 class="text-lg font-bold" style="color:#0A1128;">By client</h2>
                <p class="text-sm mt-1" style="color:#5b6b84;">Grouped by Telegram reporter/chat or manual reporter name. Marking paid saves a billing report in the database.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y" style="divide-color:#d8dde6;">
                    <thead style="background:#f7f9fc;">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Client</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Tickets</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Hours</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Amount</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y" style="divide-color:#e8ebf2;">
                        @forelse($byReporter as $row)
                            <tr class="align-top">
                                <td class="px-4 py-4 text-sm">
                                    <div class="font-semibold" style="color:#0A1128;">{{ $row['label'] }}</div>
                                    <div class="text-xs mt-1" style="color:#6b7a90;">
                                        @if($row['chat_id']) Chat ID: {{ $row['chat_id'] }} @endif
                                        @if($row['username']) · {{ '@'.$row['username'] }} @endif
                                    </div>
                                    <div class="text-xs mt-1" style="color:#6b7a90;">{{ $row['entries'] }} {{ Str::plural('entry', $row['entries']) }}</div>
                                </td>
                                <td class="px-4 py-4 text-sm">
                                    <div class="space-y-1">
                                        @foreach($row['tickets'] as $trow)
                                            @if($trow['ticket'])
                                                <div>
                                                    <a class="underline font-semibold" style="color:#001F54;" href="{{ route('tickets.show', $trow['ticket']) }}" wire:navigate>#{{ $trow['ticket']->id }}</a>
                                                    <span style="color:#4b5b75;">{{ \Illuminate\Support\Str::limit($trow['ticket']->subject, 35) }}</span>
                                                    <span class="text-xs" style="color:#6b7a90;">({{ number_format($trow['hours'], 2) }}h)</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-sm text-right font-semibold" style="color:#0A1128;">{{ number_format($row['hours'], 2) }}</td>
                                <td class="px-4 py-4 text-sm text-right" style="color:#4b5b75;">{{ $row['amount'] > 0 ? number_format($row['amount'], 2) : '—' }}</td>
                                <td class="px-4 py-4 text-right">
                                    <x-confirm-action action="markReporterPaid('{{ $row['key'] }}')" message="Mark these entries as paid and save a billing report for {{ $row['label'] }}?" label="Mark paid" confirmLabel="Mark as paid" class="btn-comic btn-orange px-4 py-2 text-sm font-semibold" style="" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm" style="color:#5b6b84;">No unbilled time entries for this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tv-card overflow-hidden">
            <div class="px-6 py-4 border-b" style="border-color:#d8dde6;">
                <h2 class="text-lg font-bold" style="color:#0A1128;">Unbilled entries</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y" style="divide-color:#d8dde6;">
                    <thead style="background:#f7f9fc;">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Client / Ticket</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Hours</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y" style="divide-color:#e8ebf2;">
                        @forelse($entries as $entry)
                            @php $meta = $entry->ticket ? (function($t){ $name = trim((string)($t->reporter_name ?? '')); $u = trim((string)($t->reporter_username ?? '')); $cid = trim((string)($t->reporter_chat_id ?? '')); return $name !== '' ? $name : ($u !== '' ? '@'.$u : ($cid !== '' ? 'Chat '.$cid : 'Unknown client')); })($entry->ticket) : 'Unknown client'; @endphp
                            <tr>
                                <td class="px-4 py-3 text-sm whitespace-nowrap" style="color:#4b5b75;">
                                    {{ $entry->worked_at?->format('M jS, Y') }}
                                    @if($entry->user)<div class="text-xs" style="color:#8a96a8;">{{ $entry->user->name }}</div>@endif
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-medium" style="color:#001F54;">{{ $meta }}</div>
                                    @if($entry->ticket)
                                        <a class="underline" style="color:#001F54;" href="{{ route('tickets.show', $entry->ticket) }}" wire:navigate>#{{ $entry->ticket->id }}</a>
                                        <span style="color:#4b5b75;">{{ \Illuminate\Support\Str::limit($entry->ticket->subject, 35) }}</span>
                                    @else
                                        <span style="color:#5b6b84;">Deleted ticket</span>
                                    @endif
                                    @if($entry->description)<div class="text-xs mt-1" style="color:#6b7a90;">{{ \Illuminate\Support\Str::limit($entry->description, 60) }}</div>@endif
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-semibold whitespace-nowrap" style="color:#0A1128;">
                                    {{ number_format((float) $entry->hours, 2) }}
                                    @if($entry->amount !== null)<div class="text-xs font-normal" style="color:#6b7a90;">{{ number_format($entry->amount, 2) }}</div>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-6 py-10 text-center text-sm" style="color:#5b6b84;">No unbilled time entries.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @else
    <div class="tv-card overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color:#d8dde6;">
            <h2 class="text-lg font-bold" style="color:#0A1128;">Paid billing reports</h2>
            <p class="text-sm mt-1" style="color:#5b6b84;">Saved reports. Entries in these reports are no longer in unbilled billing.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y" style="divide-color:#d8dde6;">
                <thead style="background:#f7f9fc;">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Paid at</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Period</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Hours</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y" style="divide-color:#e8ebf2;">
                    @forelse($paidReports as $report)
                        <tr>
                            <td class="px-4 py-3 text-sm whitespace-nowrap" style="color:#4b5b75;">
                                {{ $report->paid_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') ?: $report->created_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') }}
                                @if($report->creator)<div class="text-xs" style="color:#8a96a8;">by {{ $report->creator->name }}</div>@endif
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <div class="font-semibold" style="color:#0A1128;">{{ $report->reporter_label ?: $report->reporter_key }}</div>
                                <div class="text-xs mt-1" style="color:#6b7a90;">{{ $report->reporter_chat_id ? 'Chat '.$report->reporter_chat_id : '' }} {{ $report->reporter_username ? '@'.$report->reporter_username : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap" style="color:#4b5b75;">
                                {{ $report->period_from?->format('M jS, Y') ?: '—' }} to {{ $report->period_to?->format('M jS, Y') ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold" style="color:#0A1128;">{{ number_format((float) $report->total_hours, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-right" style="color:#4b5b75;">{{ (float) $report->total_amount > 0 ? number_format((float) $report->total_amount, 2) : '—' }}</td>
                            <td class="px-4 py-3 text-sm"><span class="tv-badge tv-badge-fixed">{{ $report->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-10 text-center text-sm" style="color:#5b6b84;">No paid billing reports yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
