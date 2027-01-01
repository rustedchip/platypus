<x-app-layout>

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 tv-profile">
        <div class="mb-6">
            <p class="text-sm font-semibold uppercase tracking-wide" style="color:#FCA311;">{{ config('app.name', 'Platypus Tickets') }}</p>
            <h1 class="text-3xl font-bold" style="color:#0A1128;">Profile</h1>
            <p class="mt-1 text-sm" style="color:#4b5b75;">Manage your account details, password, and access.</p>
        </div>

        <div class="space-y-6">
            <div class="p-4 sm:p-8 tv-card">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            <div class="p-4 sm:p-8 tv-card">
                <div class="max-w-xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            <div class="p-4 sm:p-8 tv-card">
                <div class="max-w-xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
