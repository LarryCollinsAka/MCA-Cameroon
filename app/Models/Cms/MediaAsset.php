<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    use HasUuids, SoftDeletes;

    public const KINDS = [
        'image',
        'document',
        'video',
        'audio',
    ];

    protected $fillable = [
        'disk',
        'path',
        'original_name',
        'mime_type',
        'extension',
        'kind',
        'size_bytes',
        'width',
        'height',
        'duration_seconds',
        'checksum',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(MediaAssetTranslation::class);
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function translation(string $locale): ?MediaAssetTranslation
    {
        $this->loadMissing('translations');

        return $this->translations->firstWhere('locale', $locale);
    }

    public function titleFor(string $locale): string
    {
        return $this->translation($locale)?->title
            ?: $this->original_name;
    }

    public function altFor(string $locale): string
    {
        return (string) ($this->translation($locale)?->alt ?? '');
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->size_bytes;

        return match (true) {
            $bytes >= 1048576 =>
            number_format($bytes / 1048576, 1) . ' MB',

            $bytes >= 1024 =>
            number_format($bytes / 1024, 0) . ' KB',

            default => $bytes . ' B',
        };
    }
}
