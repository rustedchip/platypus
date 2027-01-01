{{-- Inline confirmation (no browser dialog). Usage:
     <x-confirm-action action="deleteTicket" message="Delete this ticket?" label="Delete" class="..." style="..." /> --}}
@props([
    'action',
    'message' => 'Are you sure?',
    'label' => 'Delete',
    'confirmLabel' => 'Confirm',
    'class' => 'text-sm underline',
    'style' => 'color:#8a1f1f;',
])

<div x-data="{ open: false }" class="inline-block w-full">
    <button type="button" @click="open = true" class="{{ $class }}" style="{{ $style }}" x-show="!open">{{ $label }}</button>
    <div x-show="open" x-cloak class="rounded-md p-3 text-sm flex flex-col gap-3" style="background:#fdecec;border:1px solid #8a1f1f;color:#8a1f1f;">
        <span>{{ $message }}</span>
        <div class="flex items-center gap-2">
            <button type="button" @click="open = false" class="btn-comic btn-flash-white px-4 py-1 text-sm font-semibold">Cancel</button>
            <button type="button" wire:click="{{ $action }}" @click="open = false" class="btn-comic btn-blue px-4 py-1 text-sm font-semibold" style="background:#8a1f1f;border-color:#8a1f1f;">{{ $confirmLabel }}</button>
        </div>
    </div>
</div>
