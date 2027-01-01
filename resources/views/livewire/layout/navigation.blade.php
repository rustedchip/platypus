<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="bg-white border-b" style="border-color:#d8dde6;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20">
            <div class="flex items-center">
                <a href="{{ route('tickets.index') }}" wire:navigate class="shrink-0 flex items-center">
                    <span class="font-black text-2xl uppercase tracking-wide" style="color:#001F54;font-family:'rubik-black',Arial,sans-serif;">{{ config('app.name', 'Platypus Tickets') }}</span>
                </a>
                <div class="hidden sm:flex sm:items-center sm:ms-10 space-x-8">
                    <a href="{{ route('tickets.index') }}" wire:navigate
                       class="text-[15px] {{ request()->routeIs('tickets.index') || request()->routeIs('tickets.show') || request()->routeIs('tickets.create') || request()->routeIs('tickets.edit') ? 'font-bold' : 'font-medium' }}"
                       style="color:#001F54;" onmouseover="this.style.color='#FCA311'" onmouseout="this.style.color='#001F54'">
                        Tickets
                    </a>
                    <a href="{{ route('tickets.merged') }}" wire:navigate
                       class="text-[15px] {{ request()->routeIs('tickets.merged') ? 'font-bold' : 'font-medium' }}"
                       style="color:#001F54;" onmouseover="this.style.color='#FCA311'" onmouseout="this.style.color='#001F54'">
                        Merged
                    </a>
                    <a href="{{ route('billing.index') }}" wire:navigate
                       class="text-[15px] {{ request()->routeIs('billing.*') ? 'font-bold' : 'font-medium' }}"
                       style="color:#001F54;" onmouseover="this.style.color='#FCA311'" onmouseout="this.style.color='#001F54'">
                        Billing
                    </a>
                    <a href="{{ route('settings.index') }}" wire:navigate
                       class="text-[15px] {{ request()->routeIs('settings.*') ? 'font-bold' : 'font-medium' }}"
                       style="color:#001F54;" onmouseover="this.style.color='#FCA311'" onmouseout="this.style.color='#001F54'">
                        Settings
                    </a>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md bg-white hover:opacity-80 focus:outline-none transition" style="color:#001F54;">
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" wire:navigate>{{ __('Profile') }}</x-dropdown-link>
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>{{ __('Log Out') }}</x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md hover:bg-gray-100 focus:outline-none transition" style="color:#001F54;">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t" style="border-color:#d8dde6;">
        <div class="pt-2 pb-3 space-y-1 px-4">
            <x-responsive-nav-link :href="route('tickets.index')" :active="request()->routeIs('tickets.index') || request()->routeIs('tickets.show') || request()->routeIs('tickets.create') || request()->routeIs('tickets.edit')" wire:navigate>{{ __('Tickets') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('tickets.merged')" :active="request()->routeIs('tickets.merged')" wire:navigate>{{ __('Merged') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('billing.index')" :active="request()->routeIs('billing.*')" wire:navigate>{{ __('Billing') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*')" wire:navigate>{{ __('Settings') }}</x-responsive-nav-link>
        </div>
        <div class="pt-4 pb-3 border-t" style="border-color:#d8dde6;">
            <div class="px-4">
                <div class="font-medium text-base" style="color:#001F54;" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="font-medium text-sm" style="color:#5b6b84;">{{ auth()->user()->email }}</div>
            </div>
            <div class="mt-3 space-y-1 px-4">
                <x-responsive-nav-link :href="route('profile')" wire:navigate>{{ __('Profile') }}</x-responsive-nav-link>
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>{{ __('Log Out') }}</x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
