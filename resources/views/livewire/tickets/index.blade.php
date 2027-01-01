<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">{{ config('app.name', 'Platypus Tickets') }}</p>
            <h1 class="text-3xl font-bold" style="color:#0A1128;">Tech Tickets</h1>
            <p class="mt-1 text-sm" style="color:#4b5b75;">Inbound Telegram and manual tickets.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-sm" style="color:#4b5b75;">Total: <span class="font-semibold" style="color:#001F54;">{{ $tickets->total() }}</span></div>
            <a href="{{ route('tickets.create') }}" wire:navigate class="btn-comic btn-orange px-4 py-2 text-sm font-semibold">New ticket</a>
        </div>
    </div>

    <div class="tv-card p-4 mb-5">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">Search</label>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search subject, message, reporter..."
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">Status</label>
                <select wire:model.live="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                    <option value="all">All</option>
                    <option value="open">Open</option>
                    <option value="in_progress">In progress</option>
                    <option value="fixed">Fixed</option>
                </select>
            </div>
            <div class="flex items-end">
                <button wire:click="$set('search',''); $set('status','all')" type="button" class="btn-comic btn-flash-white w-full py-2 text-sm font-semibold">Clear</button>
            </div>
        </div>
    </div>

    <div class="tv-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y" style="divide-color:#d8dde6;">
                <thead style="background:#f7f9fc;">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Ticket</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Reporter</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Received</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y" style="divide-color:#e8ebf2;">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-[#fafbfd]">
                            <td class="px-4 py-4 align-top">
                                <div class="font-semibold" style="color:#0A1128;">#{{ $ticket->id }} — {{ $ticket->subject }}</div>
                                <div class="text-sm mt-1" style="color:#5b6b84;">{{ \Illuminate\Support\Str::limit($ticket->description, 120) }}</div>
                                <div class="text-xs mt-1" style="color:#8a96a8;">{{ $ticket->source }}</div>
                            </td>
                            <td class="px-4 py-4 align-top text-sm" style="color:#001F54;">
                                <div class="font-medium">{{ $ticket->reporter_name ?: 'Unknown' }}</div>
                                <div style="color:#5b6b84;">
                                    @if($ticket->reporter_username){{ '@' . $ticket->reporter_username }} · @endif
                                    {{ $ticket->reporter_chat_id ?: '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <span class="tv-badge tv-badge-{{ $ticket->status }}">{{ str_replace('_', ' ', $ticket->status) }}</span>
                            </td>
                            <td class="px-4 py-4 align-top text-sm whitespace-nowrap" style="color:#4b5b75;">
                                {{ $ticket->created_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') }}
                            </td>
                            <td class="px-4 py-4 align-top text-right">
                                <a href="{{ route('tickets.show', $ticket) }}" wire:navigate class="btn-comic btn-blue inline-block px-4 py-2 text-sm font-semibold">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="text-lg font-semibold" style="color:#0A1128;">No tickets yet</div>
                                <p class="mt-2 text-sm" style="color:#5b6b84;">When your Telegram bot receives a message, or you create one manually, it will appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tickets->hasPages())
            <div class="px-4 py-3 border-t" style="border-color:#d8dde6;">{{ $tickets->links() }}</div>
        @endif
    </div>
</div>
