<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8" x-data="{ confirmingDelete: null }">
    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">{{ config('app.name', 'Platypus Tickets') }}</p>
            <h1 class="text-3xl font-bold" style="color:#0A1128;">Users</h1>
            <p class="mt-1 text-sm" style="color:#4b5b75;">Create and manage app users. Registration is disabled.</p>
        </div>
        <a href="{{ route('settings.index') }}" wire:navigate class="btn-comic btn-flash-white px-4 py-2 text-sm font-semibold">Back to settings</a>
    </div>

    @if (session('users_notice'))
        <div class="mb-5 rounded-md p-3 text-sm" style="background:#e6f6ee;border:1px solid #198754;color:#0f6a45;">{{ session('users_notice') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="tv-card p-6">
            <h2 class="text-lg font-bold mb-4" style="color:#0A1128;">Create user</h2>
            <form wire:submit="createUser" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Name</label>
                    <input wire:model="name" type="text" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Email</label>
                    <input wire:model="email" type="email" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Password</label>
                    <input wire:model="password" type="password" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm" style="color:#001F54;">
                    <input type="checkbox" wire:model="is_admin" class="rounded border-gray-300" style="color:#001F54;">
                    Admin
                </label>
                <button type="submit" class="btn-comic btn-blue px-5 py-2 text-sm font-semibold">Create user</button>
            </form>
        </div>

        <div class="lg:col-span-2 tv-card overflow-hidden">
            <div class="px-6 py-4 border-b" style="border-color:#d8dde6;">
                <h2 class="text-lg font-bold" style="color:#0A1128;">Existing users</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y" style="divide-color:#d8dde6;">
                    <thead style="background:#f7f9fc;">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Email</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Role</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider" style="color:#4b5b75;">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y" style="divide-color:#e8ebf2;">
                        @foreach($users as $user)
                            <tr>
                                <td class="px-4 py-3 text-sm font-semibold" style="color:#0A1128;">
                                    {{ $user->name }}
                                    @if($user->id === auth()->id()) <span class="text-xs font-normal" style="color:#6b7a90;">(you)</span> @endif
                                </td>
                                <td class="px-4 py-3 text-sm" style="color:#4b5b75;">{{ $user->email }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="tv-badge {{ $user->is_admin ? 'tv-badge-fixed' : 'tv-badge-open' }}">{{ $user->is_admin ? 'admin' : 'user' }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-right space-x-3">
                                    @if($user->id !== auth()->id())
                                        <button wire:click="toggleAdmin({{ $user->id }})" class="underline" style="color:#001F54;">{{ $user->is_admin ? 'Remove admin' : 'Make admin' }}</button>
                                        <button type="button" @click="confirmingDelete = {{ $user->id }}" class="underline" style="color:#8a1f1f;">Delete</button>
                                    @else
                                        <span class="text-xs" style="color:#6b7a90;">—</span>
                                    @endif
                                </td>
                            </tr>
                            @if($user->id !== auth()->id())
                                <tr x-show="confirmingDelete === {{ $user->id }}" x-cloak>
                                    <td colspan="4" class="px-4 py-3">
                                        <div class="rounded-md p-3 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3" style="background:#fdecec;border:1px solid #8a1f1f;color:#8a1f1f;">
                                            <span>Delete <strong>{{ $user->name }}</strong> ({{ $user->email }})? This cannot be undone.</span>
                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="confirmingDelete = null" class="btn-comic btn-flash-white px-4 py-1 text-sm font-semibold">Cancel</button>
                                                <button type="button" wire:click="deleteUser({{ $user->id }})" @click="confirmingDelete = null" class="btn-comic btn-blue px-4 py-1 text-sm font-semibold" style="background:#8a1f1f;border-color:#8a1f1f;">Confirm delete</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
