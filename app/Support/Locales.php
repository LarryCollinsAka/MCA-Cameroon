<?php

namespace App\Support;

use App\Models\Locale;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reads the active public languages from the database.
 *
 * Falls back to English and French when the locales table is missing or
 * empty (for example before the CMS migration has been run).
 */
final class Locales
{
    private const CACHE_KEY = 'cms.locales.active';

    /**
     * @return Collection<int, array{code: string, name: string, native_name: string, direction: string, is_default: bool}>
     */
    public static function active(): Collection
    {
        $rows = Cache::remember(self::CACHE_KEY, 300, function (): array {
            try {
                if (! Schema::hasTable('locales')) {
                    return self::fallbackRows();
                }

                $rows = Locale::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(['code', 'name', 'native_name', 'direction', 'is_default'])
                    ->map(fn (Locale $locale): array => [
                        'code' => $locale->code,
                        'name' => $locale->name,
                        'native_name' => $locale->native_name,
                        'direction' => $locale->direction,
                        'is_default' => (bool) $locale->is_default,
                    ])
                    ->all();

                return $rows !== [] ? $rows : self::fallbackRows();
            } catch (Throwable) {
                return self::fallbackRows();
            }
        });

        return collect($rows);
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return self::active()->pluck('code')->all();
    }

    public static function isActive(?string $code): bool
    {
        return $code !== null && in_array($code, self::codes(), true);
    }

    public static function defaultCode(): string
    {
        $default = self::active()->firstWhere('is_default', true)['code'] ?? null;
        $fallback = config('app.fallback_locale', 'en');

        return $default ?? (self::isActive($fallback) ? $fallback : (self::codes()[0] ?? 'en'));
    }

    public static function direction(string $code): string
    {
        return self::active()->firstWhere('code', $code)['direction'] ?? 'ltr';
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return list<array{code: string, name: string, native_name: string, direction: string, is_default: bool}> */
    private static function fallbackRows(): array
    {
        return [
            ['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'direction' => 'ltr', 'is_default' => true],
            ['code' => 'fr', 'name' => 'French', 'native_name' => 'Français', 'direction' => 'ltr', 'is_default' => false],
        ];
    }
}
