<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gives a new upload a readable, SEO-friendly file name based on its original
 * name (or title): `volkswagen-logo.webp`, then `volkswagen-logo-2.webp`, …
 * when that name is already in use in the same directory.
 */
class MediaFilename
{
    private const int MAX_LENGTH = 100;

    public static function assign(Media $media): void
    {
        // Uploads arrive as a `file` array that Curator's observer copies onto
        // the record after this hook, so the name is changed in there.
        $file = $media->getAttributes()['file'] ?? null;
        $source = is_array($file) ? $file : $media->getAttributes();

        $name = (string) ($source['name'] ?? '');
        $ext = (string) ($source['ext'] ?? '');
        $current = (string) ($source['path'] ?? '');
        $diskName = (string) ($source['disk'] ?? $media->disk);

        // Only files the uploader just stored as {name}.{ext}.
        if ($name === '' || $ext === '' || ! str_ends_with($current, "{$name}.{$ext}")) {
            return;
        }

        $base = self::base($name, $media->title);

        if ($base === null) {
            return;
        }

        $directory = trim(substr($current, 0, -strlen("{$name}.{$ext}")), '/');
        $prefix = $directory === '' ? '' : "{$directory}/";
        $disk = Storage::disk($diskName);

        for ($n = 1; ; $n++) {
            $candidate = $n === 1 ? $base : "{$base}-{$n}";
            $path = "{$prefix}{$candidate}.{$ext}";

            if (! self::isTaken($diskName, $prefix, $candidate, $path, $current)) {
                break;
            }
        }

        if ($path !== $current) {
            $disk->move($current, $path);
        }

        if (is_array($file)) {
            $media->file = [...$file, 'name' => $candidate, 'path' => $path];
        } else {
            $media->name = $candidate;
            $media->path = $path;
        }
    }

    /**
     * The slug to name the file after, or null to leave the name alone.
     */
    private static function base(string $name, ?string $title): ?string
    {
        // Name clash suffix the Curator uploader adds (`-{unix time}` with an optional retry number).
        $name = (string) preg_replace('/-\d{10}(?:-\d+)?$/', '', $name);

        $source = Str::isUuid($name) ? (string) $title : $name;
        $slug = Str::of($source)->slug()->limit(self::MAX_LENGTH, '')->trim('-')->toString();

        return $slug === '' ? null : $slug;
    }

    /**
     * In use by another record or file. Any extension counts, because the WebP
     * and AVIF versions of `foo.jpg` and `foo.png` would both be `foo.webp`.
     */
    private static function isTaken(string $diskName, string $prefix, string $candidate, string $path, string $current): bool
    {
        $disk = Storage::disk($diskName);

        foreach ([$path, "{$prefix}{$candidate}.webp", "{$prefix}{$candidate}.avif"] as $file) {
            // The upload itself is already on disk under its own name.
            if ($file !== $current && $disk->exists($file)) {
                return true;
            }
        }

        return Media::query()
            ->where('disk', $diskName)
            ->where('path', 'like', "{$prefix}{$candidate}.%")
            ->exists();
    }
}
