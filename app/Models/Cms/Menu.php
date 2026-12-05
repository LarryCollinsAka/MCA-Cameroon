<?php

namespace App\Models\Cms;

use App\Services\Cms\ContentResolver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    use HasUuids;

    protected $fillable = ['key', 'name'];

    protected static function booted(): void
    {
        static::saved(fn () => ContentResolver::forgetMenus());
        static::deleted(fn () => ContentResolver::forgetMenus());
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }
}
