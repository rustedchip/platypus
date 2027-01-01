@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium mb-1', 'style' => 'color:#001F54;']) }}>
    {{ $value ?? $slot }}
</label>
