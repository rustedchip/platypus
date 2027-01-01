<?php

namespace App\Services\Telegram;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramClient
{
    public function sendMessage(string $chatId, string $text): bool
    {
        $token = (string) config('services.telegram.bot_token');
        if ($token === '' || $chatId === '' || $chatId === 'unknown') {
            return false;
        }

        try {
            $response = Http::timeout(10)->asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
            ]);

            if (! $response->successful() || $response->json('ok') !== true) {
                Log::warning('telegram.send_message.failed', [
                    'chat_id' => $chatId,
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('telegram.send_message.exception', [
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * @return array{file_id?:string,file_unique_id?:string,file_size?:int,file_path?:string}|null
     */
    public function getFile(string $fileId): ?array
    {
        $token = (string) config('services.telegram.bot_token');
        if ($token === '' || $fileId === '') {
            return null;
        }

        try {
            $response = Http::timeout(15)->asForm()->post("https://api.telegram.org/bot{$token}/getFile", [
                'file_id' => $fileId,
            ]);

            if (! $response->successful() || $response->json('ok') !== true) {
                Log::warning('telegram.get_file.failed', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return null;
            }

            $result = $response->json('result');
            return is_array($result) ? $result : null;
        } catch (\Throwable $e) {
            Log::warning('telegram.get_file.exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function downloadFileResponse(string $filePath): ?Response
    {
        $token = (string) config('services.telegram.bot_token');
        if ($token === '' || $filePath === '') {
            return null;
        }

        try {
            $response = Http::timeout(30)->withOptions(['stream' => true])->get("https://api.telegram.org/file/bot{$token}/{$filePath}");
            if (! $response->successful()) {
                Log::warning('telegram.download.failed', ['status' => $response->status(), 'file_path' => $filePath]);
                return null;
            }
            return $response;
        } catch (\Throwable $e) {
            Log::warning('telegram.download.exception', ['error' => $e->getMessage()]);
            return null;
        }
    }
}
