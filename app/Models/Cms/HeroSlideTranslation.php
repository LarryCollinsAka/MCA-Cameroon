<?php

namespace App\Models\Cms;

use App\Models\Cms\Concerns\PublishedTranslation;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Localised wording and image alternative text for a hero slide.
 *
 * Public queries must use the published() scope and request the exact
 * current locale. There is intentionally no language fallback.
 */
class HeroSlideTranslation extends Model
{
    use HasUuids, PublishedTranslation;

    protected $fillable = [
        'hero_slide_id',
        'locale',
        'status',
        'content',
        'published_at',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'published_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function slide(): BelongsTo
    {
        return $this->belongsTo(HeroSlide::class, 'hero_slide_id');
    }
}