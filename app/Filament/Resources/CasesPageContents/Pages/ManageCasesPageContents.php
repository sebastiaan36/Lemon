<?php

namespace App\Filament\Resources\CasesPageContents\Pages;

use App\Filament\Concerns\SavesOnlyChangedFields;
use App\Filament\Resources\CasesPageContents\CasesPageContentResource;
use App\Models\CasesPageContent;
use Filament\Resources\Pages\EditRecord;

class ManageCasesPageContents extends EditRecord
{
    use SavesOnlyChangedFields;

    protected static string $resource = CasesPageContentResource::class;

    public function mount(int|string|null $record = null): void
    {
        $singleton = CasesPageContent::getSingleton();

        parent::mount($singleton->id);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
