@props(['active'])

@php
$classes = 'block w-full ps-3 pe-4 py-2 border-l-4 text-start text-base font-medium focus:outline-none transition duration-150 ease-in-out';
$style = ($active ?? false)
            ? 'border-color:#FCA311;color:#001F54;background:#EEF0F2;'
            : 'border-color:transparent;color:#5b6b84;';
@endphp

<a {{ $attributes->merge(['class' => $classes, 'style' => $style]) }}>
    {{ $slot }}
</a>
