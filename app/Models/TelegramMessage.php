<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'update_id',
        'chat_id',
        'message_id',
        'from_username',
        'from_name',
        'type',
        'body',
        'payload',
        'message_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'message_at' => 'datetime',
            'update_id' => 'integer',
            'message_id' => 'integer',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
