<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'telegram_message_id',
        'type',
        'telegram_file_id',
        'telegram_file_unique_id',
        'file_name',
        'mime_type',
        'file_size',
        'local_path',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function telegramMessage(): BelongsTo
    {
        return $this->belongsTo(TelegramMessage::class);
    }

    public function isImage(): bool
    {
        return $this->type === 'photo' || str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isAudio(): bool
    {
        return in_array($this->type, ['audio', 'voice'], true) || str_starts_with((string) $this->mime_type, 'audio/');
    }

    public function isVideo(): bool
    {
        return in_array($this->type, ['video', 'video_note'], true) || str_starts_with((string) $this->mime_type, 'video/');
    }
}
