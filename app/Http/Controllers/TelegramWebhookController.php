<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessTelegramUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function receive(Request $request): JsonResponse
    {
        $secret = (string) config('services.telegram.webhook_secret');
        $header = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if ($secret === '' || ! hash_equals($secret, $header)) {
            Log::warning('telegram.webhook.unauthorized', ['ip' => $request->ip()]);
            return response()->json(['ok' => false], 403);
        }

        $payload = $request->all();
        if (! isset($payload['update_id'])) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        if (config('queue.default') === 'sync') {
            ProcessTelegramUpdate::dispatchSync($payload);
        } else {
            ProcessTelegramUpdate::dispatch($payload);
        }

        return response()->json(['ok' => true]);
    }
}
