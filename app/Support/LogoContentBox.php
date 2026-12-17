<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/**
 * The visible part of a logo file: many uploaded logos have wide transparent
 * margins, which makes them look much smaller than other logos at the same
 * size. The box is measured once with GD and kept in
 * `custom_properties.content_box` as fractions of the image
 * (x, y, w, h), together with the file path it was measured on.
 */
class LogoContentBox
{
    /** Alpha (0 opaque … 127 transparent) below which a pixel counts as logo. */
    private const int ALPHA_THRESHOLD = 100;

    /** Pixels sampled along the longest side. */
    private const int SAMPLES = 500;

    /**
     * @var list<string>
     */
    private const array EXTENSIONS = ['png', 'webp', 'gif'];

    /**
     * @return array{x: float, y: float, w: float, h: float}|null
     */
    public static function for(Media $media): ?array
    {
        if (! self::isMeasurable($media)) {
            return null;
        }

        $stored = $media->custom_properties['content_box'] ?? null;

        if (is_array($stored) && ($stored['path'] ?? null) === $media->path) {
            return self::box($stored);
        }

        return self::measure($media);
    }

    public static function isMeasurable(Media $media): bool
    {
        return in_array(strtolower((string) $media->ext), self::EXTENSIONS, true);
    }

    /**
     * Measure the file and store the result.
     *
     * @return array{x: float, y: float, w: float, h: float}|null
     */
    public static function measure(Media $media): ?array
    {
        $box = self::measureFile($media);

        $properties = $media->custom_properties ?? [];
        $properties['content_box'] = $box === null ? ['path' => $media->path] : ['path' => $media->path, ...$box];
        $media->custom_properties = $properties;
        $media->saveQuietly();

        return $box;
    }

    /**
     * @return array{x: float, y: float, w: float, h: float}|null
     */
    private static function measureFile(Media $media): ?array
    {
        try {
            $contents = Storage::disk($media->disk)->get($media->path);
            $size = $contents ? @getimagesizefromstring($contents) : false;

            // GD runs out of memory on very large files, which cannot be caught.
            if ($size === false || ! self::fitsInMemory((int) $size[0], (int) $size[1])) {
                return null;
            }

            $image = @imagecreatefromstring($contents);
        } catch (\Throwable) {
            return null;
        }

        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $step = max(1, intdiv(max($width, $height), self::SAMPLES));
        [$minX, $minY, $maxX, $maxY] = [$width, $height, -1, -1];

        for ($y = 0; $y < $height; $y += $step) {
            for ($x = 0; $x < $width; $x += $step) {
                $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;

                if ($alpha < self::ALPHA_THRESHOLD) {
                    $minX = min($minX, $x);
                    $maxX = max($maxX, $x);
                    $minY = min($minY, $y);
                    $maxY = max($maxY, $y);
                }
            }
        }

        imagedestroy($image);

        if ($maxX < 0) {
            return null;
        }

        // Sampling may miss up to one step at each edge.
        $minX = max(0, $minX - $step);
        $minY = max(0, $minY - $step);
        $maxX = min($width, $maxX + $step);
        $maxY = min($height, $maxY + $step);

        return [
            'x' => round($minX / $width, 4),
            'y' => round($minY / $height, 4),
            'w' => round(($maxX - $minX) / $width, 4),
            'h' => round(($maxY - $minY) / $height, 4),
        ];
    }

    /**
     * Whether a decoded image of this size (about 5 bytes per pixel in GD)
     * fits in the memory PHP has left.
     */
    private static function fitsInMemory(int $width, int $height): bool
    {
        $limit = self::bytes((string) ini_get('memory_limit'));

        if ($limit <= 0) {
            return true;
        }

        return $width * $height * 5 < ($limit - memory_get_usage(true)) * 0.8;
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * @param  array<string, mixed>  $stored
     * @return array{x: float, y: float, w: float, h: float}|null
     */
    private static function box(array $stored): ?array
    {
        if (! isset($stored['x'], $stored['y'], $stored['w'], $stored['h']) || $stored['w'] <= 0 || $stored['h'] <= 0) {
            return null;
        }

        return [
            'x' => (float) $stored['x'],
            'y' => (float) $stored['y'],
            'w' => (float) $stored['w'],
            'h' => (float) $stored['h'],
        ];
    }
}
