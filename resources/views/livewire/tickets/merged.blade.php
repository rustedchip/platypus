<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">{{ config('app.name', 'Platypus Tickets') }}</p>
            <h1 class="text-3xl font-bold" style="color:#0A1128;">Merged Tickets</h1>
            <p class="mt-1 text-sm" style="color:#4b5b75;">Tickets merged into another ticket. Kept for history.</p>
        </div>
        <div class="text-sm" style="color:#4b5b75;">Total: <span class="font-semibold" style="color:#001F54;">{{ $tickets->total() }}</span></div>
    </div>

    <div class="tv-card p-4 mb-5">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-3">
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">Search</label>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search merged tickets..."
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
            </div>
            <div class="flex items-end">
                <button wire:click="$set('search','')" type="button" class="btn-comic btn-flash-white w-full py-2 text-sm font-semibold">Clear</button>
            </div>
        </div>
    </div>

    <div class="tv-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y" style="divide-color:#d8dde6;">
                <thead style="background:#f7f9fc;">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Ticket</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Merged into</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Merged at</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y" style="divide-color:#e8ebf2;">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-[#fafbfd]">
                            <td class="px-4 py-4 align-top">
                                <div class="font-semibold" style="color:#0A1128;">#{{ $ticket->id }} — {{ $ticket->subject }}</div>
                                <div class="text-sm mt-1" style="color:#5b6b84;">{{ \Illuminate\Support\Str::limit($ticket->description, 120) }}</div>
                            </td>
                            <td class="px-4 py-4 align-top text-sm">
                                @if($ticket->mergedInto)
                                    <a class="underline font-semibold" style="color:#001F54;" href="{{ route('tickets.show', $ticket->mergedInto) }}" wire:navigate>#{{ $ticket->mergedInto->id }} — {{ \Illuminate\Support\Str::limit($ticket->mergedInto->subject, 50) }}</a>
                                @else
                                    <span style="color:#5b6b84;">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 align-top text-sm whitespace-nowrap" style="color:#4b5b75;">{{ $ticket->merged_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') ?: '—' }}</td>
                            <td class="px-4 py-4 align-top text-right">
                                <a href="{{ route('tickets.show', $ticket) }}" wire:navigate class="btn-comic btn-flash-white inline-block px-4 py-2 text-sm font-semibold">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-12 text-center text-sm" style="color:#5b6b84;">No merged tickets.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tickets->hasPages())
            <div class="px-4 py-3 border-t" style="border-color:#d8dde6;">{{ $tickets->links() }}</div>
        @endif
    </div>
</div>
