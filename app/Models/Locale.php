<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A language the platform can publish in. Languages are database records,
 * so adding or disabling one is a CMS action rather than a code change.
 */
class Locale extends Model
{
    use HasUuids;

    protected $fillable = ['code', 'name', 'native_name', 'direction', 'is_active', 'is_default', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Locales::forget());
        static::deleted(fn () => Locales::forget());
    }
}
