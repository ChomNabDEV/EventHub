<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'organization_id', 'subscription_id', 'amount', 'currency', 'method', 'reference', 'status',
    'customer_note', 'admin_note', 'recorded_by', 'paid_at', 'gateway_transaction_id',
    'gateway_qr_string', 'gateway_qr_image', 'gateway_deeplink', 'gateway_checkout_url',
    'gateway_apv', 'gateway_payment_type', 'gateway_bank_ref', 'gateway_expires_at', 'gateway_verified_at',
])]
class BillingPayment extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'gateway_expires_at' => 'datetime',
            'gateway_verified_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(OrganizationSubscription::class, 'subscription_id'); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
