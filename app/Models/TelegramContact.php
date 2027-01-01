<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramContact extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ALLOWED = 'allowed';
    public const STATUS_BLOCKED = 'blocked';

    protected $fillable = [
        'chat_id',
        'username',
        'name',
        'status',
        'first_seen_at',
        'last_seen_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function isAllowed(): bool
    {
        return $this->status === self::STATUS_ALLOWED;
    }
}
