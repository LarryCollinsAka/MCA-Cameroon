<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Represents a real-world individual independently of their
 * platform authentication account.
 */
#[Fillable([
    'full_name',
    'given_name',
    'middle_name',
    'family_name',
    'preferred_name',
    'name_suffix',
])]
class Person extends Model
{
    use HasUuids;

    /**
     * The person's optional platform authentication account.
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * The person's optional contact and profile information.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }
}
