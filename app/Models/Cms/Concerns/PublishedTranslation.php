<?php

namespace App\Models\Cms\Concerns;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared query rules for translation models.
 *
 * A language version is public only when it is "published" and its
 * publication date has been reached. There is deliberately no fallback to
 * another language: an unapproved or missing translation is never shown.
 */
trait PublishedTranslation
{
    /** @param Builder<static> $query */
    public function scopePublished(Builder $query, ?string $locale = null): Builder
    {
        $table = $this->getTable();

        return $query
            ->where("{$table}.status", PublicationStatus::Published->value)
            ->when($locale !== null, fn (Builder $q) => $q->where("{$table}.locale", $locale))
            ->where(function (Builder $q) use ($table): void {
                $q->whereNull("{$table}.published_at")->orWhere("{$table}.published_at", '<=', now());
            });
    }
}
