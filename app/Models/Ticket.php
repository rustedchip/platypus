<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_FIXED = 'fixed';
    public const STATUS_MERGED = 'merged';

    protected $fillable = [
        'source',
        'subject',
        'description',
        'status',
        'priority',
        'reporter_chat_id',
        'reporter_username',
        'reporter_name',
        'fixed_at',
        'fixed_by',
        'merged_into_ticket_id',
        'merged_at',
    ];

    protected function casts(): array
    {
        return [
            'fixed_at' => 'datetime',
            'merged_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TelegramMessage::class)->orderBy('message_at')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class)->latest();
    }

    public function fixer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fixed_by');
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'merged_into_ticket_id');
    }

    public function mergedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'merged_into_ticket_id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TicketTimeEntry::class)->orderByDesc('worked_at')->orderByDesc('id');
    }

    public function markFixed(?int $userId): void
    {
        $this->update([
            'status' => self::STATUS_FIXED,
            'fixed_at' => now(),
            'fixed_by' => $userId,
        ]);
    }

    public function markOpen(): void
    {
        $this->update([
            'status' => self::STATUS_OPEN,
            'fixed_at' => null,
            'fixed_by' => null,
        ]);
    }

    public function markInProgress(): void
    {
        $this->update([
            'status' => self::STATUS_IN_PROGRESS,
            'fixed_at' => null,
            'fixed_by' => null,
        ]);
    }

    public function isMerged(): bool
    {
        return $this->status === self::STATUS_MERGED;
    }

    public function isManual(): bool
    {
        return $this->source === 'manual';
    }
}
