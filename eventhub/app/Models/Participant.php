<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['full_name', 'email', 'phone', 'notes', 'last_registered_at'])]
class Participant extends Model
{
    protected function casts(): array
    {
        return ['last_registered_at' => 'datetime'];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }
}
