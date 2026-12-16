<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'organization_id', 'event_id', 'registration_id', 'event_payment_id', 'amount', 'currency',
    'status', 'method', 'reference', 'reason', 'processed_by', 'processed_at',
])]
class EventRefund extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'processed_at' => 'datetime'];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function registration(): BelongsTo { return $this->belongsTo(Registration::class); }
    public function payment(): BelongsTo { return $this->belongsTo(EventPayment::class, 'event_payment_id'); }
    public function processor(): BelongsTo { return $this->belongsTo(User::class, 'processed_by'); }
}
