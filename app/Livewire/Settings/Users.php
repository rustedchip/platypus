<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Users extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public bool $is_admin = true;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }

    public function createUser(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_admin' => ['boolean'],
        ]);

        User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_admin' => (bool) $validated['is_admin'],
            'email_verified_at' => now(),
        ]);

        $this->reset(['name', 'email', 'password']);
        $this->is_admin = true;
        session()->flash('users_notice', 'User created.');
    }

    public function toggleAdmin(int $userId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $user = User::findOrFail($userId);
        if ($user->id === Auth::id()) {
            return;
        }
        $user->update(['is_admin' => ! $user->is_admin]);
    }

    public function deleteUser(int $userId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $user = User::findOrFail($userId);
        if ($user->id === Auth::id()) {
            return;
        }
        $user->delete();
        session()->flash('users_notice', 'User deleted.');
    }

    public function render()
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        return view('livewire.settings.users', [
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }
}
