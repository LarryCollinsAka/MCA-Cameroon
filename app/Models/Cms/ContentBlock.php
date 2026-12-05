<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reusable, typed section of a page (hero, indicators, about, news panel...).
 * Language-neutral configuration lives in "settings"; wording lives in the
 * per-language translations.
 */
class ContentBlock extends Model
{
    use HasUuids;

    protected $fillable = ['key', 'type', 'settings', 'is_active', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'is_active' => 'boolean'];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ContentBlockTranslation::class);
    }
}
