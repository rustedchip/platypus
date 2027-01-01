<footer class="mt-10 py-6 bg-dark-blue" style="color:#EEF0F2;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
        <div class="flex items-center gap-3">
            <span class="uppercase tracking-wide" style="font-family:'rubik-black',Arial,sans-serif;">{{ config('app.name', 'Platypus Tickets') }}</span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <span>Copyright &copy;</span>
            <img src="{{ asset('thinkervolt/brand/flash-white.svg') }}" alt="thinkervolt" class="brand-logo-sm">
            <span>2019 - {{ date('Y') }}</span>
        </div>
    </div>
</footer>
