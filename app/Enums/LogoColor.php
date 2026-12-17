<?php

namespace App\Enums;

/**
 * How a block of client logos is shown. Yellow, white and black recolour
 * every logo (via a CSS mask), whatever colour the uploaded file has;
 * Original shows the files as they are.
 */
enum LogoColor: string
{
    case Yellow = 'yellow';
    case White = 'white';
    case Black = 'black';
    case Original = 'original';

    public function label(): string
    {
        return match ($this) {
            self::Yellow => 'Geel',
            self::White => 'Wit',
            self::Black => 'Zwart',
            self::Original => 'Originele kleuren',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $color): array => [$color->value => $color->label()])
            ->all();
    }
}
