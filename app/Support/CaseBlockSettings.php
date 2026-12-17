<?php

namespace App\Support;

/**
 * Per-block layout settings of a case page, stored as JSON on the case
 * (`block_settings`). Editors can move the text over an image block, darken
 * that image, and give a plain content block a background colour from the
 * house palette. Everything is validated here so the page only ever receives
 * known values.
 */
class CaseBlockSettings
{
    /**
     * Blocks with text over a full-width image or video.
     *
     * @var list<string>
     */
    public const array IMAGE_BLOCKS = ['campaign', 'story'];

    /**
     * Blocks that sit on the page background.
     *
     * @var list<string>
     */
    public const array BACKGROUND_BLOCKS = [
        'overview',
        'highlight',
        'pre_callout',
        'callout',
        'secondary_story',
        'results',
        'optional_panel',
    ];

    /**
     * @var array<string, string>
     */
    public const array TEXT_POSITIONS = [
        'left' => 'Links',
        'center' => 'Midden',
        'right' => 'Rechts',
    ];

    /**
     * @var array<string, string>
     */
    public const array BACKGROUNDS = [
        'white' => 'Wit',
        'black' => 'Zwart',
        'yellow' => 'Geel',
        'green' => 'Groen',
    ];

    public const int MAX_OVERLAY = 90;

    /**
     * Options for the "darken image" select: 0, 10, … 90 percent.
     *
     * @return array<int, string>
     */
    public static function overlayOptions(): array
    {
        return collect(range(0, self::MAX_OVERLAY, 10))
            ->mapWithKeys(fn (int $percent): array => [$percent => $percent === 0 ? 'Niet donkerder' : "{$percent}% donkerder"])
            ->all();
    }

    /**
     * The settings as the case page uses them, with defaults filled in.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array<string, array{textPosition: string, overlay: int}|array{background: string|null}>
     */
    public static function forPage(?array $stored): array
    {
        $stored ??= [];
        $settings = [];

        foreach (self::IMAGE_BLOCKS as $block) {
            $values = is_array($stored[$block] ?? null) ? $stored[$block] : [];
            $position = $values['text_position'] ?? null;

            $settings[self::key($block)] = [
                'textPosition' => is_string($position) && array_key_exists($position, self::TEXT_POSITIONS) ? $position : 'right',
                'overlay' => max(0, min(self::MAX_OVERLAY, (int) ($values['overlay'] ?? 0))),
            ];
        }

        foreach (self::BACKGROUND_BLOCKS as $block) {
            $background = is_array($stored[$block] ?? null) ? ($stored[$block]['background'] ?? null) : null;

            $settings[self::key($block)] = [
                'background' => is_string($background) && array_key_exists($background, self::BACKGROUNDS) ? $background : null,
            ];
        }

        return $settings;
    }

    private static function key(string $block): string
    {
        return lcfirst(str_replace('_', '', ucwords($block, '_')));
    }
}
