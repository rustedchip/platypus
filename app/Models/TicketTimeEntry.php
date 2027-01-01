<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketTimeEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'user_id',
        'billing_report_id',
        'worked_at',
        'hours',
        'hourly_rate',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'worked_at' => 'date',
            'hours' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function billingReport(): BelongsTo
    {
        return $this->belongsTo(BillingReport::class);
    }

    public function getAmountAttribute(): ?float
    {
        if ($this->hourly_rate === null) {
            return null;
        }

        return round(((float) $this->hours) * ((float) $this->hourly_rate), 2);
    }
}
