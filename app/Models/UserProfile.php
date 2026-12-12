<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'person_id',
    'phone',
    'alternate_phone',
    'address_line_1',
    'address_line_2',
    'city',
    'region',
    'postal_code',
    'country_code',
    'timezone',
    'avatar_path',
])]
class UserProfile extends Model
{
    use HasUuids;

    /**
     * The individual to whom this profile belongs.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}