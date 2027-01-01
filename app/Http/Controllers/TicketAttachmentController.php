<?php

namespace App\Http\Controllers;

use App\Models\TicketAttachment;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\WebhookProcessor;

class TicketAttachmentController extends Controller
{
    public function show(TicketAttachment $attachment, TelegramClient $telegram)
    {
        if ($attachment->status === 'too_large') {
            abort(422, 'File is too large to download via Telegram bot API (max 20 MB).');
        }
        if ($attachment->status === 'failed') {
            abort(422, $attachment->error_message ?: 'Attachment unavailable.');
        }
        if (! $attachment->telegram_file_id) {
            abort(404);
        }

        $file = $telegram->getFile($attachment->telegram_file_id);
        $filePath = is_array($file) ? ($file['file_path'] ?? null) : null;
        $fileSize = is_array($file) ? ($file['file_size'] ?? $attachment->file_size) : $attachment->file_size;

        if (! $filePath) {
            $attachment->update(['status' => 'failed', 'error_message' => 'Could not fetch file from Telegram.']);
            abort(502, 'Could not fetch file from Telegram.');
        }

        if ($fileSize && (int) $fileSize > WebhookProcessor::MAX_FILE_SIZE) {
            $attachment->update(['status' => 'too_large', 'error_message' => 'File is larger than 20 MB Telegram bot limit.']);
            abort(422, 'File is too large to download via Telegram bot API (max 20 MB).');
        }

        $response = $telegram->downloadFileResponse($filePath);
        if (! $response) {
            $attachment->update(['status' => 'failed', 'error_message' => 'Could not download file from Telegram.']);
            abort(502, 'Could not download file from Telegram.');
        }

        $name = $attachment->file_name ?: basename($filePath) ?: ('attachment-' . $attachment->id);
        $mime = $attachment->mime_type ?: ($response->header('Content-Type') ?: 'application/octet-stream');

        $attachment->update(['status' => 'ready', 'error_message' => null]);

        $disposition = 'attachment'; // safe default; html should not render inline in-app
        if (str_starts_with($mime, 'image/') || str_starts_with($mime, 'audio/') || str_starts_with($mime, 'video/') || $mime === 'application/pdf') {
            $disposition = 'inline';
        }

        return response()->stream(function () use ($response) {
            $body = $response->toPsrResponse()->getBody();
            while (! $body->eof()) {
                echo $body->read(8192);
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition . '; filename="' . addslashes($name) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
