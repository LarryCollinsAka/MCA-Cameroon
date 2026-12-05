<?php

namespace App\Models\Cms;

use App\Services\Cms\ContentResolver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItemTranslation extends Model
{
    use HasUuids;

    protected $fillable = [
        'menu_item_id', 'locale', 'status', 'label', 'description',
        'featured_title', 'featured_text', 'featured_label',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => ContentResolver::forgetMenus());
        static::deleted(fn () => ContentResolver::forgetMenus());
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }
}
