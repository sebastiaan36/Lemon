<?php

namespace App\Filament\Resources\Blogs\Pages;

use App\Filament\Concerns\SavesOnlyChangedFields;
use App\Filament\Resources\Blogs\BlogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBlog extends EditRecord
{
    use SavesOnlyChangedFields;

    protected static string $resource = BlogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
