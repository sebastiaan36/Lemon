<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\SavesOnlyChangedFields;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use SavesOnlyChangedFields;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (): bool => $this->record->is(auth()->user())),
        ];
    }
}
