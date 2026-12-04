<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Laravel\Passkeys\Passkey as LaravelPasskey;

/**
 * Application-specific passkey model.
 *
 * Extends Laravel Passkeys while using UUID identifiers,
 * keeping the package's authentication functionality intact.
 *
 * @property string $id
 * @property string $user_id
 */
class Passkey extends LaravelPasskey
{
    use HasUuids;
}
