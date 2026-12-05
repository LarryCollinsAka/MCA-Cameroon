<?php

namespace App\Models\Cms;

use App\Models\Cms\Concerns\PublishedTranslation;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostTranslation extends Model
{
    use HasUuids, PublishedTranslation;

    protected $fillable = [
        'post_id', 'locale', 'status', 'slug', 'title', 'summary', 'body', 'cover_alt', 'venue',
        'meta_title', 'meta_description', 'published_at', 'approved_by', 'approved_at',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
