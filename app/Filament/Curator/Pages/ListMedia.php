<?php

namespace App\Filament\Curator\Pages;

use App\Filament\Curator\MediaResource;
use Awcodes\Curator\Resources\Media\Pages\ListMedia as BaseListMedia;

class ListMedia extends BaseListMedia
{
    protected static string $resource = MediaResource::class;

    /**
     * Quick buttons next to "Sort by"; values of the table's "type" filter.
     */
    public const array MEDIA_TYPE_BUTTONS = [
        '' => 'Alles',
        'image' => 'Afbeeldingen',
        'video' => "Video's",
    ];

    public function getMediaTypeFilter(): string
    {
        return (string) ($this->tableFilters['type']['value'] ?? '');
    }

    public function setMediaTypeFilter(string $type): void
    {
        if (! array_key_exists($type, self::MEDIA_TYPE_BUTTONS)) {
            return;
        }

        $this->tableFilters['type']['value'] = $type === '' ? null : $type;

        $this->updatedTableFilters();
    }
}
