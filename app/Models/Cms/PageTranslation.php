<?php

namespace App\Models\Cms;

use App\Models\Cms\Concerns\PublishedTranslation;
use App\Services\Cms\ContentResolver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageTranslation extends Model
{
    use HasUuids, PublishedTranslation;

    protected $fillable = [
        'page_id', 'locale', 'status', 'slug', 'title', 'summary', 'body',
        'meta_title', 'meta_description', 'published_at', 'approved_by', 'approved_at',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Menus link to pages only while a translation is published.
        static::saved(fn () => ContentResolver::forgetMenus());
        static::deleted(fn () => ContentResolver::forgetMenus());
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
