<?php

namespace App\Services\Cms;

use App\Models\Cms\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use Illuminate\Support\Str;

class MediaManager
{
    public function kindOf(UploadedFile $file): ?string
    {
        $extension = $this->extensionOf($file);

        foreach (config('cms.media.types', []) as $kind => $extensions) {
            if (in_array($extension, $extensions, true)) {
                return $kind;
            }
        }

        return null;
    }

    public function store(UploadedFile $file, ?string $userId = null): MediaAsset
    {
        $extension = $this->extensionOf($file);
        $kind = $this->kindOf($file);

        if ($kind === null) {
            throw new InvalidArgumentException(
                __('This file type is not allowed.')
            );
        }

        $this->validateMimeType($file, $extension);

        $maxKb = (int) config("cms.media.max_kb.{$kind}", 0);

        if ($maxKb > 0 && $file->getSize() > $maxKb * 1024) {
            throw new InvalidArgumentException(
                __('The file is larger than :size MB.', [
                    'size' => round($maxKb / 1024),
                ])
            );
        }

        $width = null;
        $height = null;

        if ($kind === 'image') {
            $info = @getimagesize($file->getRealPath());

            if ($info === false) {
                throw new InvalidArgumentException(
                    __('The file is not a valid image.')
                );
            }

            $width = $info[0];
            $height = $info[1];
        }

        $disk = (string) config('cms.media.disk', 'public');

        $directory = 'media/' . now()->format('Y/m');

        $filename = (string) Str::uuid7() . '.' . $extension;

        $path = null;

        try {
            $path = $file->storeAs($directory, $filename, $disk);

            if ($path === false || $path === null) {
                throw new RuntimeException('The media file could not be stored.');
            }

            return MediaAsset::query()->create([
                'disk' => $disk,
                'path' => $path,
                'original_name' => $this->originalName($file),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'extension' => $extension,
                'kind' => $kind,
                'size_bytes' => $file->getSize(),
                'width' => $width,
                'height' => $height,
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'created_by' => $userId,
            ]);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }
    }

    private function validateMimeType(
        UploadedFile $file,
        string $extension
    ): void {
        $allowedMimeTypes = config(
            "cms.media.mime_types.{$extension}",
            []
        );

        $detectedMimeType = strtolower(
            (string) $file->getMimeType()
        );

        if (
            $allowedMimeTypes === []
            || ! in_array($detectedMimeType, $allowedMimeTypes, true)
        ) {
            throw new InvalidArgumentException(
                __('The file contents do not match an allowed file type.')
            );
        }
    }

    private function extensionOf(UploadedFile $file): string
    {
        $extension = strtolower(
            (string) $file->getClientOriginalExtension()
        );

        return match ($extension) {
            'jpeg', 'jpe' => 'jpg',
            default => $extension,
        };
    }

    private function originalName(UploadedFile $file): string
    {
        $name = str_replace(
            '\\',
            '/',
            $file->getClientOriginalName()
        );

        return Str::limit(basename($name), 250, '');
    }
}