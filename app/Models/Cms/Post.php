<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'type',
        'is_featured',
        'is_active',
        'cover_image_path',
        'cover_media_id',
        'starts_at',
        'ends_at',
        'created_by',
        'updated_by',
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

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_id');
    }


    /** Attached documents, video, audio and images, in display order. */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'post_media')
            ->using(PostMedia::class)
            ->withPivot('id', 'sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }
}
