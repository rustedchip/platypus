<?php

namespace App\Jobs;

use App\Services\Telegram\WebhookProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessTelegramUpdate implements ShouldQueue
{
    use Queueable;

    public function __construct(public array $payload)
    {
    }

    public function handle(WebhookProcessor $processor): void
    {
        try {
            $processor->process($this->payload);
        } catch (\Throwable $e) {
            Log::error('telegram.webhook.process_failed', [
                'update_id' => $this->payload['update_id'] ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
