<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Str;

/**
 * Represents a reusable content block assigned to a page.
 *
 * Assignments have their own UUIDv7 identifiers so they can be
 * independently referenced, audited and managed in the CMS.
 */
class PageBlockAssignment extends Pivot
{
    use HasUuids;

    protected $table = 'page_block_assignments';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * Generate UUIDv7 identifiers consistently across the application.
     */
    public function newUniqueId(): string
    {
        return (string) Str::uuid7();
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
