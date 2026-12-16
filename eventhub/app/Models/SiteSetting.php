<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'organization_name',
    'tagline',
    'contact_email',
    'contact_phone',
    'address',
    'logo_path',
    'updated_by',
])]
class SiteSetting extends Model
{
}
