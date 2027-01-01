<?php

use App\Livewire\Billing\Index as BillingIndex;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Settings\Users as SettingsUsers;
use App\Livewire\Tickets\Create as TicketsCreate;
use App\Livewire\Tickets\Edit as TicketsEdit;
use App\Livewire\Tickets\Index as TicketsIndex;
use App\Livewire\Tickets\Merged as TicketsMerged;
use App\Livewire\Tickets\Show as TicketsShow;
use App\Http\Controllers\TicketAttachmentController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('tickets', TicketsIndex::class)->name('tickets.index');
    Route::get('tickets/create', TicketsCreate::class)->name('tickets.create');
    Route::get('tickets/merged', TicketsMerged::class)->name('tickets.merged');
    Route::get('tickets/{ticket}', TicketsShow::class)->name('tickets.show');
    Route::get('tickets/{ticket}/edit', TicketsEdit::class)->name('tickets.edit');
    Route::get('attachments/{attachment}', [TicketAttachmentController::class, 'show'])->name('attachments.show');
    Route::get('billing', BillingIndex::class)->name('billing.index');
    Route::get('settings', SettingsIndex::class)->name('settings.index');
    Route::get('settings/users', SettingsUsers::class)->name('settings.users')->middleware('can:admin');
    Route::redirect('dashboard', '/tickets')->name('dashboard');
    Route::view('profile', 'profile')->name('profile');
});

require __DIR__.'/auth.php';
