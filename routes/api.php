<?php

use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/telegram', [TelegramWebhookController::class, 'receive'])->name('webhooks.telegram');
