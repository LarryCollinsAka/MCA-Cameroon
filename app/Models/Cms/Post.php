<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * News, press releases, events and blog posts share one structure and
 * differ by "type".
 */
class Post extends Model
{
    use HasUuids, SoftDeletes;

    public const TYPES = ['news', 'press_release', 'event', 'blog'];

    protected $fillable = [
        'type', 'is_featured', 'is_active', 'cover_image_path', 'starts_at', 'ends_at',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class);
    }
}
