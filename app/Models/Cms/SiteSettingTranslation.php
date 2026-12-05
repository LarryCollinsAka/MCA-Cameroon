<?php

namespace App\Models\Cms;

use App\Services\Cms\ContentResolver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SiteSettingTranslation extends Model
{
    use HasUuids;

    protected $fillable = ['site_setting_id', 'locale', 'value'];

    protected static function booted(): void
    {
        static::saved(fn () => ContentResolver::forgetSettings());
        static::deleted(fn () => ContentResolver::forgetSettings());
    }
}
