<?php

namespace App\Enums;

enum BlogType: string
{
    case Article = 'article';
    case Podcast = 'podcast';

    public function label(): string
    {
        return match ($this) {
            self::Article => 'Artikel',
            self::Podcast => 'Podcast',
        };
    }

    /**
     * Label op de kaart en in het filter op de site (Engels, zoals de rest van de site).
     */
    public function siteLabel(): string
    {
        return match ($this) {
            self::Article => 'Article',
            self::Podcast => 'Podcast',
        };
    }
}
