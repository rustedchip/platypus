<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">{{ config('app.name', 'Platypus Tickets') }}</p>
            <h1 class="text-3xl font-bold" style="color:#0A1128;">Settings</h1>
            <p class="mt-1 text-sm" style="color:#4b5b75;">Control Telegram auto-replies and who is allowed to create tickets.</p>
        </div>
        @can('admin')
            <a href="{{ route('settings.users') }}" wire:navigate class="btn-comic btn-blue px-4 py-2 text-sm font-semibold">Manage users</a>
        @endcan
    </div>

    @if (session('settings_saved'))
        <div class="mb-5 rounded-md p-3 text-sm" style="background:#e6f6ee;border:1px solid #198754;color:#0f6a45;">{{ session('settings_saved') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <form wire:submit="save" class="tv-card p-6 space-y-5">
                <div>
                    <h2 class="text-lg font-bold" style="color:#0A1128;">Telegram behavior</h2>
                    <p class="text-sm mt-1" style="color:#5b6b84;">These settings are stored in the database and override .env defaults.</p>
                </div>

                <label class="flex items-start gap-3">
                    <input type="checkbox" wire:model="auto_reply_enabled" class="mt-1 rounded border-gray-300" style="color:#001F54;">
                    <div>
                        <div class="font-semibold" style="color:#001F54;">Auto-reply when a message is received</div>
                        <div class="text-sm" style="color:#5b6b84;">Sends one reply per new inbound message.</div>
                    </div>
                </label>
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Auto-reply message</label>
                    <textarea wire:model="auto_reply_message" rows="3" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]"></textarea>
                    @error('auto_reply_message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <hr style="border-color:#e3e7ef;">

                <label class="flex items-start gap-3">
                    <input type="checkbox" wire:model="auth_required" class="mt-1 rounded border-gray-300" style="color:#001F54;">
                    <div>
                        <div class="font-semibold" style="color:#001F54;">Require authorization before creating tickets</div>
                        <div class="text-sm" style="color:#5b6b84;">When enabled, only chats marked <strong>Allowed</strong> can create/store tickets. Others are ignored (or get the unauthorized reply below).</div>
                    </div>
                </label>
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Unauthorized reply (optional)</label>
                    <textarea wire:model="unauthorized_reply_message" rows="2" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]" placeholder="Leave empty to silently ignore unauthorized chats"></textarea>
                    @error('unauthorized_reply_message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <hr style="border-color:#e3e7ef;">

                <label class="flex items-start gap-3">
                    <input type="checkbox" wire:model="fixed_reply_enabled" class="mt-1 rounded border-gray-300" style="color:#001F54;">
                    <div>
                        <div class="font-semibold" style="color:#001F54;">Send Telegram message when a ticket is fixed</div>
                        <div class="text-sm" style="color:#5b6b84;">Sends the original message(s) and your fixed note to the reporter chat.</div>
                    </div>
                </label>
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Fixed message (appended after the original message)</label>
                    <textarea wire:model="fixed_reply_message" rows="2" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]"></textarea>
                    @error('fixed_reply_message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <button type="submit" class="btn-comic btn-blue px-5 py-2 text-sm font-semibold">Save settings</button>
                </div>
            </form>
        </div>

        <div class="space-y-6">
            <div class="tv-card p-6">
                <h2 class="text-lg font-bold" style="color:#0A1128;">How authorization works</h2>
                <ul class="mt-3 text-sm space-y-2" style="color:#5b6b84;">
                    <li>• New chats appear here as <strong>Pending</strong> when they message the bot.</li>
                    <li>• Set a chat to <strong>Allowed</strong> to accept its messages/tickets.</li>
                    <li>• Set to <strong>Blocked</strong> to ignore it.</li>
                    <li>• When "Require authorization" is off, all chats are accepted (default).</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="tv-card p-6 mt-6">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="text-lg font-bold" style="color:#0A1128;">Telegram contacts</h2>
            <span class="text-sm" style="color:#5b6b84;">{{ $contacts->count() }} contact(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y" style="divide-color:#d8dde6;">
                <thead style="background:#f7f9fc;">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase" style="color:#4b5b75;">Chat</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase" style="color:#4b5b75;">Status</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase" style="color:#4b5b75;">Last seen</th>
                        <th class="px-3 py-2 text-right text-xs font-semibold uppercase" style="color:#4b5b75;">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="divide-color:#e8ebf2;">
                    @forelse ($contacts as $contact)
                        <tr>
                            <td class="px-3 py-3 text-sm">
                                <div class="font-semibold" style="color:#001F54;">{{ $contact->name ?: 'Unknown' }}</div>
                                <div style="color:#5b6b84;">{{ $contact->username ? '@'.$contact->username.' · ' : '' }}{{ $contact->chat_id }}</div>
                            </td>
                            <td class="px-3 py-3 text-sm">
                                <span class="tv-badge {{ $contact->status === 'allowed' ? 'tv-badge-fixed' : ($contact->status === 'blocked' ? '' : 'tv-badge-in_progress') }}" style="{{ $contact->status === 'blocked' ? 'background:#fde8e8;color:#a11a1a;border-color:#e81500;' : '' }}">{{ $contact->status }}</span>
                            </td>
                            <td class="px-3 py-3 text-sm" style="color:#5b6b84;">{{ $contact->last_seen_at?->timezone(config('app.display_timezone'))->format('M jS, Y g:i A') ?: '—' }}</td>
                            <td class="px-3 py-3 text-sm text-right space-x-2">
                                <button wire:click="approveContact({{ $contact->id }})" class="underline" style="color:#0f6a45;">Allow</button>
                                <button wire:click="setPendingContact({{ $contact->id }})" class="underline" style="color:#8a5600;">Pending</button>
                                <button wire:click="blockContact({{ $contact->id }})" class="underline" style="color:#a11a1a;">Block</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-sm text-center" style="color:#5b6b84;">No contacts yet. They appear after someone messages the bot.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
