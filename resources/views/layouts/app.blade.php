<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Thinkervolt Tickets') }}</title>
        <link rel="icon" href="{{ asset('thinkervolt/brand/favicon.svg') }}" type="image/svg+xml">
        <link rel="stylesheet" href="{{ asset('thinkervolt/css/handcraft.css') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="rubik-regular antialiased" style="background:#EEF0F2;color:#001F54;">
        <div class="min-h-screen flex flex-col">
            <livewire:layout.navigation />

            @if (isset($header))
                <header class="bg-white border-b" style="border-color:#d8dde6;">
                    <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <main class="flex-1">
                {{ $slot }}
            </main>

            <footer class="mt-10 py-6 bg-dark-blue" style="color:#EEF0F2;">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('thinkervolt/brand/flash-white.svg') }}" alt="Thinkervolt" class="brand-logo-sm">
                        <span>Ticketing</span>
                    </div>
                    <div>Copyright &copy; Thinkervolt 2019 - {{ date('Y') }}</div>
                </div>
            </footer>
        </div>
    </body>
</html>
