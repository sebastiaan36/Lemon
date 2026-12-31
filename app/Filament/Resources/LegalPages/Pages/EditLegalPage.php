<?php

namespace App\Filament\Resources\LegalPages\Pages;

use App\Filament\Concerns\SavesOnlyChangedFields;
use App\Filament\Resources\LegalPages\LegalPageResource;
use Filament\Resources\Pages\EditRecord;

class EditLegalPage extends EditRecord
{
    use SavesOnlyChangedFields;

    protected static string $resource = LegalPageResource::class;
}
