<?php

namespace App\Livewire\Settings;

use App\Models\Setting;
use App\Models\TelegramContact;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public bool $auto_reply_enabled = true;
    public string $auto_reply_message = '';
    public bool $auth_required = false;
    public string $unauthorized_reply_message = '';
    public bool $fixed_reply_enabled = true;
    public string $fixed_reply_message = '';

    public function mount(): void
    {
        $this->auto_reply_enabled = Setting::bool('telegram.auto_reply_enabled', (bool) config('services.telegram.auto_reply', true));
        $this->auto_reply_message = (string) Setting::get('telegram.auto_reply_message', (string) config('services.telegram.auto_reply_message', ''));
        $this->auth_required = Setting::bool('telegram.auth_required', false);
        $this->unauthorized_reply_message = (string) Setting::get('telegram.unauthorized_reply_message', "Your chat is not authorized yet. Please wait for approval. — Thinkervolt");
        $this->fixed_reply_enabled = Setting::bool('telegram.fixed_reply_enabled', true);
        $this->fixed_reply_message = (string) Setting::get('telegram.fixed_reply_message', "It has been fixed. ✅");
    }

    public function save(): void
    {
        $this->validate([
            'auto_reply_message' => ['nullable', 'string', 'max:1000'],
            'unauthorized_reply_message' => ['nullable', 'string', 'max:1000'],
            'fixed_reply_message' => ['nullable', 'string', 'max:1000'],
        ]);

        Setting::set('telegram.auto_reply_enabled', $this->auto_reply_enabled ? '1' : '0');
        Setting::set('telegram.auto_reply_message', $this->auto_reply_message);
        Setting::set('telegram.auth_required', $this->auth_required ? '1' : '0');
        Setting::set('telegram.unauthorized_reply_message', $this->unauthorized_reply_message);
        Setting::set('telegram.fixed_reply_enabled', $this->fixed_reply_enabled ? '1' : '0');
        Setting::set('telegram.fixed_reply_message', $this->fixed_reply_message);

        session()->flash('settings_saved', 'Settings saved.');
    }

    public function approveContact(int $id): void
    {
        $contact = TelegramContact::findOrFail($id);
        $contact->update(['status' => TelegramContact::STATUS_ALLOWED, 'approved_at' => now()]);
    }

    public function blockContact(int $id): void
    {
        $contact = TelegramContact::findOrFail($id);
        $contact->update(['status' => TelegramContact::STATUS_BLOCKED, 'approved_at' => null]);
    }

    public function setPendingContact(int $id): void
    {
        $contact = TelegramContact::findOrFail($id);
        $contact->update(['status' => TelegramContact::STATUS_PENDING, 'approved_at' => null]);
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'contacts' => TelegramContact::query()->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'allowed' THEN 1 ELSE 2 END")->orderByDesc('last_seen_at')->get(),
        ]);
    }
}
