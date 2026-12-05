<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Application-specific Sanctum personal access token.
 *
 * Extends Laravel Sanctum's implementation while enforcing
 * the application's UUIDv7 identifier convention.
 *
 * @property string $id
 * @property string $tokenable_id
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use HasUuids;
}