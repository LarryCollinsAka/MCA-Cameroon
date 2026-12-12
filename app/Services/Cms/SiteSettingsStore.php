<?php

namespace App\Services\Cms;

use App\Models\Cms\SiteSetting;
use App\Models\Cms\SiteSettingTranslation;

/**
 * Reads and writes site settings from the administration dashboard.
 *
 * Saving goes through Eloquent models on purpose: their events clear the
 * public cache, so a change appears on the website straight away.
 */
class SiteSettingsStore
{
    /** Language-neutral setting (logos, switches, URLs). */
    public function plain(string $key, mixed $default = null): mixed
    {
        $setting = SiteSetting::query()->where('key', $key)->first();

        return $setting?->value ?? $default;
    }

    /** Wording that differs per language (taglines, address, labels). */
    public function translated(string $key, string $locale): ?string
    {
        $setting = SiteSetting::query()->where('key', $key)->first();

        return $setting?->translations()->where('locale', $locale)->value('value');
    }

    public function setPlain(string $key, mixed $value): void
    {
        $setting = SiteSetting::query()->firstOrNew(['key' => $key]);
        $setting->is_translatable = false;
        $setting->value = $value;
        $setting->save();
    }

    public function setTranslated(string $key, string $locale, ?string $value): void
    {
        $setting = SiteSetting::query()->firstOrNew(['key' => $key]);
        $setting->is_translatable = true;
        $setting->save();

        $translation = SiteSettingTranslation::query()->firstOrNew([
            'site_setting_id' => $setting->id,
            'locale' => $locale,
        ]);
        $translation->value = $value;
        $translation->save();
    }
}
