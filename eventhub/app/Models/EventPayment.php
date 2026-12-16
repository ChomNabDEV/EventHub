<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id', 'event_id', 'registration_id', 'amount', 'currency', 'method', 'status',
    'reference', 'note', 'recorded_by', 'gateway_transaction_id', 'gateway_qr_string',
    'gateway_qr_image', 'gateway_deeplink', 'gateway_checkout_url', 'gateway_apv',
    'gateway_payment_type', 'gateway_bank_ref', 'gateway_expires_at', 'gateway_verified_at', 'paid_at',
])]
class EventPayment extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_expires_at' => 'datetime',
            'gateway_verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function registration(): BelongsTo { return $this->belongsTo(Registration::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
    public function refunds(): HasMany { return $this->hasMany(EventRefund::class); }
}
