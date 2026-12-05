<?php

namespace App\Models\Cms;

use App\Models\Cms\Concerns\PublishedTranslation;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentBlockTranslation extends Model
{
    use HasUuids, PublishedTranslation;

    protected $fillable = ['content_block_id', 'locale', 'status', 'content', 'published_at', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['content' => 'array', 'published_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(ContentBlock::class, 'content_block_id');
    }
}
