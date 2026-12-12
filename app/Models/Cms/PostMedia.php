<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Str;

/**
 * Represents a media asset attached to a post.
 *
 * Each attachment has its own UUIDv7 identifier.
 */
class PostMedia extends Pivot
{
    use HasUuids;

    protected $table = 'post_media';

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