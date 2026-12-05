<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Application permission model.
 *
 * Extends Spatie's permission implementation while enforcing
 * the application's UUIDv7 identifier convention.
 */
class Permission extends SpatiePermission
{
    use HasUuids;
}