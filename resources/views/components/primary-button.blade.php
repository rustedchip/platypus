<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-comic btn-blue px-5 py-2 text-sm font-semibold']) }}>
    {{ $slot }}
</button>
