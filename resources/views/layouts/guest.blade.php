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
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
            <div>
                <a href="/" wire:navigate>
                    <img src="{{ asset('thinkervolt/brand/dark-blue.svg') }}" alt="Thinkervolt" class="brand-logo">
                </a>
            </div>
            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white overflow-hidden tv-card">
                {{ $slot }}
            </div>
            <p class="mt-6 text-sm" style="color:#5b6b84;">Thinkervolt ticketing</p>
        </div>
    </body>
</html>
