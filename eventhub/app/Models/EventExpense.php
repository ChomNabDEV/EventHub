<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['organization_id', 'event_id', 'description', 'category', 'amount', 'currency', 'reference', 'incurred_at', 'recorded_by', 'note'])]
class EventExpense extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'incurred_at' => 'datetime'];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
