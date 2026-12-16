<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['owner_id', 'name', 'slug', 'contact_email', 'contact_phone', 'website', 'logo_path', 'status'])]
class Organization extends Model
{
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['role', 'status', 'joined_at'])->withTimestamps();
    }

    public function events(): HasMany { return $this->hasMany(Event::class); }
    public function subscriptions(): HasMany { return $this->hasMany(OrganizationSubscription::class); }
    public function payments(): HasMany { return $this->hasMany(BillingPayment::class); }

    public function currentSubscription(): HasOne
    {
        return $this->hasOne(OrganizationSubscription::class)->whereIn('status', ['active', 'trialing'])->latestOfMany();
    }
}
