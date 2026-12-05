<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Application role model.
 *
 * Extends Spatie's role implementation while enforcing
 * the application's UUIDv7 identifier convention.
 */
class Role extends SpatieRole
{
    use HasUuids;
}