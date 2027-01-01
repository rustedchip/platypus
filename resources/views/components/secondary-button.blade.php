<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-comic btn-flash-white px-5 py-2 text-sm font-semibold disabled:opacity-25']) }}>
    {{ $slot }}
</button>
