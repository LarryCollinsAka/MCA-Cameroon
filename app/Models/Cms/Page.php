<?php

namespace App\Models\Cms;

use App\Services\Cms\ContentResolver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['key', 'template', 'parent_id', 'sort_order', 'is_active', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn() => ContentResolver::forgetMenus());
        static::deleted(fn() => ContentResolver::forgetMenus());
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslation::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Reusable content blocks placed on this page, in display order.
     *
     * Use the custom pivot model so UUIDv7 identifiers are generated
     * whenever assignments are created through attach(), sync(), or save().
     */
    public function blocks(): BelongsToMany
    {
        return $this->belongsToMany(ContentBlock::class, 'page_block_assignments')
            ->using(PageBlockAssignment::class)
            ->withPivot('id', 'sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }
}
