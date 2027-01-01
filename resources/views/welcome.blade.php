<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thinkervolt Tickets</title>
    <link rel="icon" href="{{ asset('thinkervolt/brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('thinkervolt/css/handcraft.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="rubik-regular antialiased min-h-screen flex flex-col" style="background:#EEF0F2;color:#001F54;">
    <header class="bg-white border-b" style="border-color:#d8dde6;">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between gap-4">
            <a href="/" class="flex items-center">
                <img src="{{ asset('thinkervolt/brand/dark-blue.svg') }}" alt="Thinkervolt" class="brand-logo">
            </a>
            <div class="flex items-center gap-4 text-sm font-medium">
                @auth
                    <a class="blue-link" href="{{ route('tickets.index') }}">Tickets</a>
                @else
                    <a class="blue-link" href="{{ route('login') }}">Log in</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 lg:py-24 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide mb-3" style="color:#FCA311;">Thinkervolt Support</p>
                <h1 class="text-4xl lg:text-5xl font-bold leading-tight" style="color:#0A1128;">Tech tickets from Telegram, in one place.</h1>
                <p class="mt-5 text-lg" style="color:#4b5b75; max-width: 38rem;">
                    Every message sent to your Telegram bot is saved automatically and turned into a ticket your team can track, comment on, and mark as fixed.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a class="btn-comic btn-blue px-6 py-3 font-semibold" href="{{ route('tickets.index') }}">Open tickets</a>
                    @else
                        <a class="btn-comic btn-blue px-6 py-3 font-semibold" href="{{ route('login') }}">Log in</a>
                    @endauth
                </div>
            </div>
            <div class="tv-card p-6 sm:p-8">
                <div class="text-sm font-semibold uppercase tracking-wide mb-4" style="color:#001F54;">How it works</div>
                <ol class="space-y-4">
                    <li class="flex gap-4">
                        <span class="flex-none inline-flex items-center justify-center w-8 h-8 rounded-full font-bold text-sm" style="background:#001F54;color:#EEF0F2;">1</span>
                        <div><div class="font-semibold" style="color:#0A1128;">Message arrives</div><div class="text-sm" style="color:#5b6b84;">Someone sends a text to your Telegram bot.</div></div>
                    </li>
                    <li class="flex gap-4">
                        <span class="flex-none inline-flex items-center justify-center w-8 h-8 rounded-full font-bold text-sm" style="background:#FCA311;color:#001F54;">2</span>
                        <div><div class="font-semibold" style="color:#0A1128;">Ticket is created</div><div class="text-sm" style="color:#5b6b84;">The message is saved and a tech ticket is opened automatically.</div></div>
                    </li>
                    <li class="flex gap-4">
                        <span class="flex-none inline-flex items-center justify-center w-8 h-8 rounded-full font-bold text-sm" style="background:#0A1128;color:#EEF0F2;">3</span>
                        <div><div class="font-semibold" style="color:#0A1128;">Fix and close</div><div class="text-sm" style="color:#5b6b84;">Your team comments, tracks progress, and marks it fixed.</div></div>
                    </li>
                </ol>
            </div>
        </div>
    </main>

    <footer class="py-6 bg-dark-blue" style="color:#EEF0F2;">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
            <div class="flex items-center gap-3">
                <img src="{{ asset('thinkervolt/brand/flash-white.svg') }}" alt="Thinkervolt" class="brand-logo-sm">
                <span>Ticketing</span>
            </div>
            <div>Copyright &copy; Thinkervolt 2019 - {{ date('Y') }}</div>
        </div>
    </footer>
</body>
</html>
