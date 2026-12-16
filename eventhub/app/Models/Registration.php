<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'event_id', 'participant_id', 'full_name', 'email', 'phone', 'ticket_code', 'status',
    'locale', 'reminder_sent_at', 'checked_in_at', 'ticket_amount', 'ticket_currency',
    'payment_status', 'payment_due_at', 'payment_confirmed_at', 'cancel_reason',
])]
class Registration extends Model
{
    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'ticket_amount' => 'decimal:2',
            'payment_due_at' => 'datetime',
            'payment_confirmed_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function participant(): BelongsTo { return $this->belongsTo(Participant::class); }
    public function payments(): HasMany { return $this->hasMany(EventPayment::class); }
    public function refunds(): HasMany { return $this->hasMany(EventRefund::class); }
}
