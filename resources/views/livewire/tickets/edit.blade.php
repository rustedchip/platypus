<div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="mb-5 flex items-center justify-between gap-4">
        <a href="{{ route('tickets.show', $ticket) }}" wire:navigate class="text-sm font-semibold hover:underline" style="color:#001F54;">&larr; Back to ticket</a>
    </div>

    <div class="tv-card p-6">
        <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">Ticket #{{ $ticket->id }}</p>
        <h1 class="text-2xl font-bold mt-1 mb-6" style="color:#0A1128;">Edit ticket</h1>

        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">Subject</label>
                <input wire:model="subject" type="text" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                @error('subject') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" style="color:#001F54;">Description</label>
                <textarea wire:model="description" rows="8" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]"></textarea>
                @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Status</label>
                    <select wire:model="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                        <option value="open">Open</option>
                        <option value="in_progress">In progress</option>
                        <option value="fixed">Fixed</option>
                        <option value="merged">Merged</option>
                    </select>
                    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Priority</label>
                    <select wire:model="priority" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                        <option value="low">Low</option>
                        <option value="normal">Normal</option>
                        <option value="high">High</option>
                    </select>
                    @error('priority') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1" style="color:#001F54;">Reporter name</label>
                    <input wire:model="reporter_name" type="text" class="w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]">
                    @error('reporter_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="pt-2 flex gap-3">
                <button type="submit" class="btn-comic btn-blue px-5 py-2 text-sm font-semibold">Save changes</button>
                <a href="{{ route('tickets.show', $ticket) }}" wire:navigate class="btn-comic btn-flash-white px-5 py-2 text-sm font-semibold">Cancel</a>
            </div>
        </form>
    </div>
</div>
