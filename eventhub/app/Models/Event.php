<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'organization_id', 'category_id', 'title', 'slug', 'summary', 'description',
    'banner_image_path', 'venue', 'address', 'starts_at', 'ends_at', 'capacity', 'ticket_price',
    'ticket_currency', 'status',
])]
class Event extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
            'ticket_price' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function registrations(): HasMany { return $this->hasMany(Registration::class); }
    public function eventPayments(): HasMany { return $this->hasMany(EventPayment::class); }
    public function eventRefunds(): HasMany { return $this->hasMany(EventRefund::class); }
    public function expenses(): HasMany { return $this->hasMany(EventExpense::class); }
    public function otherIncomes(): HasMany { return $this->hasMany(EventOtherIncome::class); }
}
