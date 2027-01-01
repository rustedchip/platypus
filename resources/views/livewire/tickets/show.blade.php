<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="mb-5 flex items-center justify-between gap-4">
        <a href="{{ route('tickets.index') }}" wire:navigate class="text-sm font-semibold hover:underline" style="color:#001F54;">&larr; Back to tickets</a>
        <div class="flex items-center gap-2">
            <a href="{{ route('tickets.edit', $ticket) }}" wire:navigate class="btn-comic btn-flash-white px-4 py-2 text-sm font-semibold">Edit</a>
            <span class="tv-badge tv-badge-{{ $ticket->status }}" @if($ticket->status === 'merged') style="background:#f0f0f0;color:#555;border-color:#999;" @endif>{{ str_replace('_', ' ', $ticket->status) }}</span>
        </div>
    </div>

    @if (session('ticket_notice'))
        <div class="mb-5 rounded-md p-3 text-sm" style="background:#e6f6ee;border:1px solid #198754;color:#0f6a45;">{{ session('ticket_notice') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="tv-card p-6">
                <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">Ticket #{{ $ticket->id }}</p>
                <h1 class="text-2xl font-bold mt-1" style="color:#0A1128;">{{ $ticket->subject }}</h1>
                <p class="mt-2 text-sm" style="color:#5b6b84;">Created {{ $ticket->created_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') }}</p>
                @if($ticket->mergedInto)
                    <p class="mt-2 text-sm" style="color:#8a5600;">Merged into <a class="underline font-semibold" href="{{ route('tickets.show', $ticket->mergedInto) }}" wire:navigate>Ticket #{{ $ticket->mergedInto->id }}</a>.</p>
                @endif

                <div class="mt-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wide mb-2" style="color:#001F54;">Description / report</h2>
                    <div class="rounded-md p-4 whitespace-pre-wrap text-[15px]" style="background:#f7f9fc; border:1px solid #e3e7ef; color:#0A1128;">{{ $ticket->description }}</div>
                </div>
            </div>

            @if($ticket->attachments->count() > 0)
            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Attachments ({{ $ticket->attachments->count() }})</h2>
                <div class="space-y-4">
                    @foreach($ticket->attachments as $att)
                        <div class="rounded-md p-4" style="background:#f7f9fc; border:1px solid #e3e7ef;">
                            <div class="flex items-center justify-between gap-3 mb-2">
                                <div class="text-sm font-semibold" style="color:#001F54;">{{ ucfirst(str_replace('_',' ', $att->type)) }}</div>
                                <div class="text-xs" style="color:#6b7a90;">
                                    @if($att->file_size) {{ number_format($att->file_size / 1024 / 1024, 2) }} MB @endif
                                    @if($att->status === 'too_large') <span style="color:#8a1f1f;">too large</span> @endif
                                    @if($att->status === 'failed') <span style="color:#8a1f1f;">unavailable</span> @endif
                                </div>
                            </div>
                            @if($att->file_name)<div class="text-xs mb-2" style="color:#5b6b84;">{{ $att->file_name }}</div>@endif

                            @if($att->status === 'too_large')
                                <div class="text-sm" style="color:#8a1f1f;">File is too big for Telegram bot download (max 20 MB). Ask the reporter to send a smaller file or a link.</div>
                            @elseif($att->status === 'failed')
                                <div class="text-sm" style="color:#8a1f1f;">{{ $att->error_message ?: 'This file is not available.' }}</div>
                            @elseif($att->isImage())
                                <a href="{{ route('attachments.show', $att) }}" target="_blank" class="block">
                                    <img src="{{ route('attachments.show', $att) }}" alt="Attachment" class="max-w-full rounded border" style="max-height:420px;border-color:#d8dde6;">
                                </a>
                            @elseif($att->isAudio())
                                <audio controls class="w-full" preload="none" src="{{ route('attachments.show', $att) }}"></audio>
                            @elseif($att->isVideo())
                                <video controls class="w-full rounded" preload="metadata" style="max-height:420px;" src="{{ route('attachments.show', $att) }}"></video>
                            @else
                                <a href="{{ route('attachments.show', $att) }}" target="_blank" class="underline text-sm font-semibold" style="color:#001F54;">Open / download file</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($ticket->messages->count() > 0)
            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Telegram messages ({{ $ticket->messages->count() }})</h2>
                <div class="space-y-3">
                    @foreach($ticket->messages as $msg)
                        <div class="rounded-md p-4" style="background:#f7f9fc; border:1px solid #e3e7ef;">
                            <div class="flex items-center justify-between gap-3 mb-2">
                                <div class="text-sm font-semibold" style="color:#001F54;">{{ $msg->from_name ?: ($msg->from_username ? '@'.$msg->from_username : 'Reporter') }}</div>
                                <div class="text-xs" style="color:#6b7a90;">{{ $msg->message_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') ?: $msg->created_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') }}</div>
                            </div>
                            <div class="text-sm whitespace-pre-wrap" style="color:#0A1128;">{{ $msg->body ?: '['.$msg->type.' message]' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Time / billing</h2>
                <div class="mb-4 text-sm" style="color:#4b5b75;">
                    <span class="font-semibold" style="color:#001F54;">Total hours:</span> {{ number_format((float) $totalHours, 2) }}
                    <span class="mx-2">·</span>
                    <span class="font-semibold" style="color:#001F54;">Billable amount:</span> {{ $totalAmount > 0 ? number_format($totalAmount, 2) : '—' }}
                    <span class="mx-2">·</span>
                    <span class="font-semibold" style="color:#001F54;">Unbilled:</span> {{ number_format((float) $unbilledHours, 2) }}h
                </div>

                <div class="space-y-3 mb-5">
                    @forelse($ticket->timeEntries as $entry)
                        <div class="rounded-md p-4 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3" style="background:#f7f9fc; border:1px solid #e3e7ef;">
                            <div>
                                <div class="text-sm font-semibold flex flex-wrap items-center gap-2" style="color:#001F54;">
                                    <span>{{ number_format((float) $entry->hours, 2) }} h @if($entry->hourly_rate !== null) <span style="color:#5b6b84;">@ {{ number_format((float) $entry->hourly_rate, 2) }}</span> @endif @if($entry->amount !== null) <span style="color:#0A1128;">= {{ number_format($entry->amount, 2) }}</span> @endif</span>
                                    @if($entry->billing_report_id)
                                        <span class="tv-badge tv-badge-fixed">paid</span>
                                    @else
                                        <span class="tv-badge tv-badge-open">unbilled</span>
                                    @endif
                                </div>
                                <div class="text-sm mt-1" style="color:#4b5b75;">{{ $entry->worked_at?->format('M jS, Y') }} @if($entry->user) · {{ $entry->user->name }} @endif</div>
                                @if($entry->description)<div class="text-sm mt-1 whitespace-pre-wrap" style="color:#0A1128;">{{ $entry->description }}</div>@endif
                                @if($entry->billing_report_id)
                                    <div class="text-xs mt-1" style="color:#0f6a45;">Included in billing report #{{ $entry->billing_report_id }}</div>
                                @endif
                            </div>
                            @if(!$entry->billing_report_id)
                                <button wire:click="deleteTimeEntry({{ $entry->id }})" wire:confirm="Delete this time entry?" type="button" class="text-sm underline" style="color:#8a1f1f;">Delete</button>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm" style="color:#5b6b84;">No time entries yet.</p>
                    @endforelse
                </div>

                <form wire:submit="addTimeEntry" class="space-y-3 border-t pt-4" style="border-color:#e3e7ef;">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color:#001F54;">Date</label>
                            <input wire:model="worked_at" type="date" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                            @error('worked_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color:#001F54;">Hours</label>
                            <input wire:model="hours" type="number" step="0.01" min="0.01" placeholder="1.00" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                            @error('hours') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1" style="color:#001F54;">Hourly rate (optional)</label>
                            <input wire:model="hourly_rate" type="number" step="0.01" min="0" placeholder="50.00" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                            @error('hourly_rate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1" style="color:#001F54;">Work note</label>
                        <input wire:model="time_description" type="text" placeholder="What was done..." class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                        @error('time_description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-comic btn-blue px-5 py-2 text-sm font-semibold">Add time entry</button>
                </form>
            </div>

            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Comments</h2>

                <div class="space-y-4 mb-6">
                    @forelse ($ticket->comments as $comment)
                        <div class="rounded-md p-4" style="background:#f7f9fc; border:1px solid #e3e7ef;">
                            <div class="flex items-center justify-between gap-3 mb-2">
                                <div class="text-sm font-semibold" style="color:#001F54;">{{ $comment->user?->name ?? 'System' }}</div>
                                <div class="text-xs" style="color:#6b7a90;">{{ $comment->created_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') }}</div>
                            </div>
                            <div class="text-sm whitespace-pre-wrap" style="color:#0A1128;">{{ $comment->body }}</div>
                        </div>
                    @empty
                        <p class="text-sm" style="color:#5b6b84;">No comments yet.</p>
                    @endforelse
                </div>

                <form wire:submit="addComment" class="space-y-3">
                    <div>
                        <label for="commentBody" class="block text-sm font-medium mb-1" style="color:#001F54;">Add a comment</label>
                        <textarea id="commentBody" wire:model="commentBody" rows="4" placeholder="Write an update, diagnosis, or fix note..."
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]"></textarea>
                        @error('commentBody') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <button type="submit" class="btn-comic btn-blue px-5 py-2 text-sm font-semibold">Add comment</button>
                    </div>
                </form>
            </div>

            <div class="tv-card p-6">
                <details>
                    <summary class="cursor-pointer text-sm font-semibold" style="color:#001F54;">Raw Telegram payload (first message)</summary>
                    <pre class="mt-3 p-3 rounded text-xs overflow-auto" style="background:#0A1128; color:#EEF0F2;">{{ json_encode($ticket->messages->first()?->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </details>
            </div>
        </div>

        <div class="space-y-6">
            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Status</h2>
                <div class="space-y-3">
                    @if($ticket->status !== 'in_progress' && $ticket->status !== 'merged')
                        <button wire:click="markInProgress" type="button" class="btn-comic btn-orange w-full py-2 text-sm font-semibold">Mark in progress</button>
                    @endif
                    @if($ticket->status !== 'fixed' && $ticket->status !== 'merged')
                        <button wire:click="markFixed" type="button" class="btn-comic btn-blue w-full py-2 text-sm font-semibold">Mark as fixed</button>
                    @endif
                    @if($ticket->status === 'fixed')
                        <button wire:click="reopen" type="button" class="btn-comic btn-flash-white w-full py-2 text-sm font-semibold">Reopen ticket</button>
                    @endif
                </div>
                <div class="mt-5 text-sm space-y-2" style="color:#4b5b75;">
                    <div><span class="font-semibold" style="color:#001F54;">Current:</span> {{ str_replace('_',' ',$ticket->status) }}</div>
                    <div><span class="font-semibold" style="color:#001F54;">Fixed at:</span> {{ $ticket->fixed_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') ?: '—' }}</div>
                    <div><span class="font-semibold" style="color:#001F54;">Fixed by:</span> {{ $ticket->fixer?->name ?: '—' }}</div>
                </div>
                @if($ticket->status !== 'merged')
                <p class="mt-4 text-xs" style="color:#6b7a90;">When marked fixed, the reporter gets a Telegram message with the report and your "fixed" note (configurable in Settings).</p>
                @endif
            </div>

            @if($ticket->status !== 'merged')
            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-2" style="color:#0A1128;">Merge another ticket into this one</h2>
                <p class="text-sm mb-4" style="color:#5b6b84;">Moves the other ticket's messages and time entries into this ticket and marks it merged.</p>
                <form wire:submit="mergeSelected" class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium mb-1" style="color:#001F54;">Ticket to merge</label>
                        <select wire:model="mergeTicketId" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                            <option value="">Select a ticket...</option>
                            @foreach($mergeCandidates as $candidate)
                                <option value="{{ $candidate->id }}">#{{ $candidate->id }} — {{ \Illuminate\Support\Str::limit($candidate->subject, 60) }}</option>
                            @endforeach
                        </select>
                        @error('mergeTicketId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-comic btn-flash-white w-full py-2 text-sm font-semibold">Merge into ticket #{{ $ticket->id }}</button>
                </form>
            </div>
            @endif

            @if($ticket->mergedTickets->count() > 0)
            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-3" style="color:#0A1128;">Merged tickets</h2>
                <ul class="space-y-2 text-sm">
                    @foreach($ticket->mergedTickets as $merged)
                        <li><a class="underline" style="color:#001F54;" href="{{ route('tickets.show', $merged) }}" wire:navigate>#{{ $merged->id }} — {{ \Illuminate\Support\Str::limit($merged->subject, 50) }}</a></li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Reporter</h2>
                <dl class="text-sm space-y-2">
                    <div><dt class="font-semibold inline" style="color:#001F54;">Name:</dt> <dd class="inline" style="color:#4b5b75;">{{ $ticket->reporter_name ?: '—' }}</dd></div>
                    <div><dt class="font-semibold inline" style="color:#001F54;">Username:</dt> <dd class="inline" style="color:#4b5b75;">{{ $ticket->reporter_username ? '@'.$ticket->reporter_username : '—' }}</dd></div>
                    <div><dt class="font-semibold inline" style="color:#001F54;">Chat ID:</dt> <dd class="inline" style="color:#4b5b75;">{{ $ticket->reporter_chat_id ?: '—' }}</dd></div>
                    <div><dt class="font-semibold inline" style="color:#001F54;">Source:</dt> <dd class="inline" style="color:#4b5b75;">{{ $ticket->source }}</dd></div>
                </dl>
            </div>

            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Danger zone</h2>
                <p class="text-sm mb-3" style="color:#5b6b84;">Deletes this ticket, its comments, messages, and time entries.</p>
                <button wire:click="deleteTicket" wire:confirm="Delete this ticket permanently?" type="button" class="btn-comic btn-flash-white w-full py-2 text-sm font-semibold" style="border-color:#8a1f1f;color:#8a1f1f;">Delete ticket</button>
            </div>

            <div class="tv-card p-6">
                <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Telegram message</h2>
                @php $msg = $ticket->messages->first(); @endphp
                <dl class="text-sm space-y-2">
                    <div><dt class="font-semibold inline" style="color:#001F54;">Update ID:</dt> <dd class="inline" style="color:#4b5b75;">{{ $msg?->update_id ?? '—' }}</dd></div>
                    <div><dt class="font-semibold inline" style="color:#001F54;">Message ID:</dt> <dd class="inline" style="color:#4b5b75;">{{ $msg?->message_id ?? '—' }}</dd></div>
                    <div><dt class="font-semibold inline" style="color:#001F54;">Message at:</dt> <dd class="inline" style="color:#4b5b75;">{{ $msg?->message_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') ?: '—' }}</dd></div>
                    <div><dt class="font-semibold inline" style="color:#001F54;">Type:</dt> <dd class="inline" style="color:#4b5b75;">{{ $msg?->type ?? '—' }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</div>
