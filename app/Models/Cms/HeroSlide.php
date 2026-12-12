<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One independently managed slide belonging to a hero content block.
 *
 * Image selection and attribution are shared across locales.
 * Slide wording and alternative text belong to HeroSlideTranslation.
 */
class HeroSlide extends Model
{
    use HasUuids;

    protected $fillable = [
        'content_block_id',
        'media_asset_id',
        'sort_order',
        'is_active',
        'image_credit',
        'source_url',
        'license_name',
        'license_url',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(ContentBlock::class, 'content_block_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(HeroSlideTranslation::class);
    }
}