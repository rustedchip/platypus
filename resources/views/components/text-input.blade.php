@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-md border-gray-300 shadow-sm focus:border-[#001F54] focus:ring-[#001F54]']) }}>
