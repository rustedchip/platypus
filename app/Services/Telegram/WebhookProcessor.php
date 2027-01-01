<?php

namespace App\Services\Telegram;

use App\Models\Setting;
use App\Models\TelegramContact;
use App\Models\TelegramMessage;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookProcessor
{
    public const MAX_FILE_SIZE = 20 * 1024 * 1024; // 20 MB Telegram bot download limit

    public function __construct(private TelegramClient $telegram)
    {
    }

    public function process(array $payload): ?Ticket
    {
        $updateId = $payload['update_id'] ?? null;
        if (! is_numeric($updateId)) {
            Log::warning('telegram.webhook.missing_update_id');
            return null;
        }

        $updateId = (int) $updateId;

        $existing = TelegramMessage::where('update_id', $updateId)->first();
        if ($existing) {
            return $existing->ticket;
        }

        $message = $payload['message'] ?? null;
        if (! is_array($message)) {
            return null;
        }

        $chat = $message['chat'] ?? [];
        $from = $message['from'] ?? [];
        $chatId = (string) ($chat['id'] ?? ($from['id'] ?? ''));
        if ($chatId === '') {
            return null;
        }

        $name = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
        $username = $from['username'] ?? ($chat['username'] ?? null);
        $messageId = isset($message['message_id']) ? (int) $message['message_id'] : null;
        $messageAt = isset($message['date']) ? Carbon::createFromTimestamp((int) $message['date']) : null;
        $text = $this->extractText($message);
        $media = $this->extractMedia($message);

        $contact = $this->upsertContact($chatId, $username, $name !== '' ? $name : null);

        if (! $this->isAuthorized($contact)) {
            $this->sendUnauthorizedReply($chatId);
            return null;
        }

        $ticket = null;
        $created = false;
        $reply = null;

        DB::transaction(function () use ($updateId, $chatId, $messageId, $username, $name, $text, $payload, $messageAt, $message, $media, &$ticket, &$created, &$reply) {
            $existing = TelegramMessage::where('update_id', $updateId)->lockForUpdate()->first();
            if ($existing) {
                $ticket = $existing->ticket;
                return;
            }

            $hasText = is_string($text) && trim($text) !== '';
            $hasMedia = $media !== null;

            if (! $hasText && ! $hasMedia) {
                TelegramMessage::create([
                    'update_id' => $updateId,
                    'chat_id' => $chatId,
                    'message_id' => $messageId,
                    'from_username' => $username,
                    'from_name' => $name !== '' ? $name : null,
                    'type' => $this->detectType($message),
                    'body' => null,
                    'payload' => $payload,
                    'message_at' => $messageAt,
                ]);
                $created = true;
                return;
            }

            $description = $hasText ? trim($text) : $this->defaultMediaDescription($media);
            $type = $hasText ? 'text' : $media['type'];

            $ticket = Ticket::create([
                'source' => 'telegram',
                'subject' => $this->makeSubject($name, $username, $chatId, $description),
                'description' => $description,
                'status' => Ticket::STATUS_OPEN,
                'priority' => 'normal',
                'reporter_chat_id' => $chatId,
                'reporter_username' => $username,
                'reporter_name' => $name !== '' ? $name : null,
            ]);

            $msg = TelegramMessage::create([
                'ticket_id' => $ticket->id,
                'update_id' => $updateId,
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'from_username' => $username,
                'from_name' => $name !== '' ? $name : null,
                'type' => $type,
                'body' => $hasText ? trim($text) : ($media['caption'] ?? null),
                'payload' => $payload,
                'message_at' => $messageAt,
            ]);

            if ($hasMedia) {
                $attachmentStatus = 'pending';
                $error = null;

                if (($media['file_size'] ?? null) !== null && (int) $media['file_size'] > self::MAX_FILE_SIZE) {
                    $attachmentStatus = 'too_large';
                    $error = 'File is larger than 20 MB Telegram bot limit.';
                    $reply = 'Sorry, that file is too big (max 20 MB). Please send a smaller file or a link.';
                }

                TicketAttachment::create([
                    'ticket_id' => $ticket->id,
                    'telegram_message_id' => $msg->id,
                    'type' => $media['type'],
                    'telegram_file_id' => $media['file_id'] ?? null,
                    'telegram_file_unique_id' => $media['file_unique_id'] ?? null,
                    'file_name' => $media['file_name'] ?? null,
                    'mime_type' => $media['mime_type'] ?? null,
                    'file_size' => $media['file_size'] ?? null,
                    'status' => $attachmentStatus,
                    'error_message' => $error,
                ]);
            }

            $created = true;
        });

        if ($created) {
            if ($reply !== null) {
                $this->telegram->sendMessage($chatId, $reply);
            } else {
                $this->sendAutoReply($chatId);
            }
        }

        return $ticket;
    }

    private function extractText(array $message): ?string
    {
        $text = $message['text'] ?? $message['caption'] ?? null;
        return is_string($text) ? $text : null;
    }

    /**
     * @return array{type:string,file_id:?string,file_unique_id:?string,file_name:?string,mime_type:?string,file_size:?int,caption:?string,supported:bool}|null
     */
    private function extractMedia(array $message): ?array
    {
        $caption = isset($message['caption']) && is_string($message['caption']) ? trim($message['caption']) : null;

        if (isset($message['photo']) && is_array($message['photo']) && $message['photo'] !== []) {
            $photo = collect($message['photo'])->sortByDesc(fn ($p) => (int) ($p['file_size'] ?? 0))->first();
            if (is_array($photo) && isset($photo['file_id'])) {
                return [
                    'type' => 'photo',
                    'file_id' => (string) $photo['file_id'],
                    'file_unique_id' => isset($photo['file_unique_id']) ? (string) $photo['file_unique_id'] : null,
                    'file_name' => null,
                    'mime_type' => 'image/jpeg',
                    'file_size' => isset($photo['file_size']) ? (int) $photo['file_size'] : null,
                    'caption' => $caption,
                    'supported' => true,
                ];
            }
        }

        $map = [
            'video' => ['type' => 'video', 'default_mime' => 'video/mp4'],
            'audio' => ['type' => 'audio', 'default_mime' => 'audio/mpeg'],
            'voice' => ['type' => 'voice', 'default_mime' => 'audio/ogg'],
            'video_note' => ['type' => 'video_note', 'default_mime' => 'video/mp4'],
            'animation' => ['type' => 'animation', 'default_mime' => 'video/mp4'],
            'document' => ['type' => 'document', 'default_mime' => 'application/octet-stream'],
            'sticker' => ['type' => 'sticker', 'default_mime' => 'image/webp'],
        ];

        foreach ($map as $key => $meta) {
            if (! isset($message[$key]) || ! is_array($message[$key])) {
                continue;
            }
            $file = $message[$key];
            if (! isset($file['file_id'])) {
                continue;
            }
            $mime = isset($file['mime_type']) && is_string($file['mime_type']) ? $file['mime_type'] : $meta['default_mime'];

            return [
                'type' => $meta['type'],
                'file_id' => (string) $file['file_id'],
                'file_unique_id' => isset($file['file_unique_id']) ? (string) $file['file_unique_id'] : null,
                'file_name' => isset($file['file_name']) && is_string($file['file_name']) ? $file['file_name'] : null,
                'mime_type' => $mime,
                'file_size' => isset($file['file_size']) ? (int) $file['file_size'] : null,
                'caption' => $caption,
            ];
        }

        return null;
    }



    private function defaultMediaDescription(?array $media): string
    {
        if (! $media) {
            return '[media]';
        }
        $caption = trim((string) ($media['caption'] ?? ''));
        if ($caption !== '') {
            return $caption;
        }
        return '[' . $media['type'] . ' attachment]';
    }

    private function upsertContact(string $chatId, ?string $username, ?string $name): TelegramContact
    {
        $contact = TelegramContact::query()->where('chat_id', $chatId)->first();
        $now = now();

        if (! $contact) {
            $defaultAllowed = ! Setting::bool('telegram.auth_required', (bool) config('services.telegram.auth_required', false));
            return TelegramContact::create([
                'chat_id' => $chatId,
                'username' => $username,
                'name' => $name,
                'status' => $defaultAllowed ? TelegramContact::STATUS_ALLOWED : TelegramContact::STATUS_PENDING,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'approved_at' => $defaultAllowed ? $now : null,
            ]);
        }

        $contact->fill([
            'username' => $username ?: $contact->username,
            'name' => $name ?: $contact->name,
            'last_seen_at' => $now,
        ]);
        $contact->save();

        return $contact;
    }

    private function isAuthorized(TelegramContact $contact): bool
    {
        if (! Setting::bool('telegram.auth_required', (bool) config('services.telegram.auth_required', false))) {
            return true;
        }

        return $contact->isAllowed();
    }

    private function sendUnauthorizedReply(string $chatId): void
    {
        if (! Setting::bool('telegram.auth_required', (bool) config('services.telegram.auth_required', false))) {
            return;
        }
        $text = trim((string) Setting::get('telegram.unauthorized_reply_message', ''));
        if ($text === '') {
            return;
        }
        $this->telegram->sendMessage($chatId, $text);
    }

    private function sendAutoReply(string $chatId): void
    {
        $enabled = Setting::bool('telegram.auto_reply_enabled', (bool) config('services.telegram.auto_reply', true));
        if (! $enabled) {
            return;
        }

        $text = (string) Setting::get('telegram.auto_reply_message', (string) config('services.telegram.auto_reply_message', ''));
        if (trim($text) === '') {
            return;
        }

        $this->telegram->sendMessage($chatId, $text);
    }

    private function makeSubject(string $name, ?string $username, string $chatId, string $text): string
    {
        $who = $name !== '' ? $name : ($username ? '@' . $username : 'Chat ' . $chatId);
        $snippet = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        $snippet = mb_substr($snippet, 0, 60);

        return "Telegram from {$who}: {$snippet}";
    }

    private function detectType(array $message): string
    {
        foreach (['text', 'photo', 'document', 'audio', 'voice', 'video', 'video_note', 'sticker', 'contact', 'location'] as $type) {
            if (array_key_exists($type, $message)) {
                return $type;
            }
        }

        return 'unknown';
    }
}
