<?php

namespace App\Filament\Curator\Pages;

use App\Filament\Curator\MediaResource;
use Awcodes\Curator\Resources\Media\Pages\CreateMedia as BaseCreateMedia;

class CreateMedia extends BaseCreateMedia
{
    protected static string $resource = MediaResource::class;

    /**
     * Curator laat na het opslaan de kenmerken van het bestand in het uploadveld
     * staan. Filament verwacht daar tekst en geeft anders een JavaScript-fout.
     */
    protected function afterCreate(): void
    {
        $this->data['file'] = [];
    }
}
