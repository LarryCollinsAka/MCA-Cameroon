<?php

namespace App\Models\Cms;

use App\Services\Cms\ContentResolver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasUuids;

    /** Named routes a menu item may point to. */
    public const ALLOWED_ROUTES = ['public.home', 'public.news.index', 'public.blog.index', 'public.sitemap'];

    protected $fillable = [
        'menu_id', 'parent_id', 'sort_order', 'link_type', 'page_id', 'route_name', 'url',
        'layout', 'open_in_new_tab', 'is_active',
    ];

    protected function casts(): array
    {
        return ['open_in_new_tab' => 'boolean', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => ContentResolver::forgetMenus());
        static::deleted(fn () => ContentResolver::forgetMenus());
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(MenuItemTranslation::class);
    }
}
