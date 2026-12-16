<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'price', 'currency', 'billing_interval', 'max_events', 'max_members', 'features', 'is_active', 'sort_order'])]
class SubscriptionPlan extends Model
{
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'max_events' => 'integer', 'max_members' => 'integer', 'features' => 'array', 'is_active' => 'boolean'];
    }

    public function subscriptions(): HasMany { return $this->hasMany(OrganizationSubscription::class, 'plan_id'); }

    public function isUnlimitedEvents(): bool { return $this->max_events === null; }
    public function isUnlimitedMembers(): bool { return $this->max_members === null; }
}
