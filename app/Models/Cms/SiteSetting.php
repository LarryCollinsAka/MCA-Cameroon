<?php

namespace App\Models\Cms;

use App\Services\Cms\ContentResolver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SiteSetting extends Model
{
    use HasUuids;

    protected $fillable = ['key', 'is_translatable', 'value'];

    protected function casts(): array
    {
        return ['is_translatable' => 'boolean', 'value' => 'array'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => ContentResolver::forgetSettings());
        static::deleted(fn () => ContentResolver::forgetSettings());
    }

    public function translations(): HasMany
    {
        return $this->hasMany(SiteSettingTranslation::class);
    }
}
