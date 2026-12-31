<?php

namespace App\Filament\Resources\IndustriesPageContents\Pages;

use App\Filament\Concerns\SavesOnlyChangedFields;
use App\Filament\Resources\IndustriesPageContents\IndustriesPageContentResource;
use App\Models\IndustriesPageContent;
use App\Models\Industry;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class ManageIndustriesPageContents extends EditRecord
{
    use SavesOnlyChangedFields {
        afterFill as rememberOpenedFields;
    }

    /**
     * Per branche (op volgorde) de hash van elk veld bij het openen van het formulier.
     *
     * @var array<int|string, array<string, string>>
     */
    #[Locked]
    public array $openedIndustryHashes = [];

    protected static string $resource = IndustriesPageContentResource::class;

    public function mount(int|string|null $record = null): void
    {
        $singleton = IndustriesPageContent::getSingleton();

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

    /**
     * De branches staan in hun eigen tabel; laad ze in de repeater.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['industries'] = Industry::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Industry $industry): array => [
                'id' => $industry->getKey(),
                ...collect($industry->getFillable())
                    ->mapWithKeys(fn (string $field): array => [$field => $industry->getAttribute($field)])
                    ->except('sort_order')
                    ->all(),
            ])
            ->values()
            ->all();

        return $data;
    }

    protected function afterFill(): void
    {
        $this->rememberOpenedFields();

        $this->openedIndustryHashes = array_map($this->hashFields(...), $this->industryStatesById());
    }

    /**
     * Sla de pagina-teksten op en synchroniseer de branches: volgorde volgt de
     * repeater, weggehaalde branches worden verwijderd. Alleen wat in dit
     * formulier is gewijzigd wordt geschreven; wat een ander intussen heeft
     * aangepast of toegevoegd blijft staan.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $industries = isset($data['industries']) ? array_values($data['industries']) : null;
        unset($data['industries']);

        return DB::transaction(function () use ($record, $data, $industries): Model {
            $record->update($data);

            if ($industries !== null) {
                $this->syncIndustries($industries);
            }

            return $record;
        });
    }

    /**
     * @param  list<array<string, mixed>>  $industries
     */
    private function syncIndustries(array $industries): void
    {
        $states = $this->industryStatesById();
        $ids = array_values(array_filter(array_column($industries, 'id')));
        $openedIds = array_keys($this->openedIndustryHashes);
        $isReordered = $ids !== array_values(array_intersect($openedIds, $ids));

        foreach ($industries as $index => $item) {
            $id = $item['id'] ?? null;
            unset($item['id']);

            $industry = filled($id) ? Industry::query()->find($id) : null;

            if ($industry === null) {
                (new Industry)->fill([...$item, 'sort_order' => $index + 1])->save();

                continue;
            }

            $changes = $this->onlyChangedFields($item, $states[$id] ?? [], $this->openedIndustryHashes[$id] ?? []);

            if ($isReordered) {
                $changes['sort_order'] = $index + 1;
            }

            $industry->fill($changes)->save();
        }

        Industry::query()->whereKey(array_diff($openedIds, $ids))->get()->each->delete();
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    private function industryStatesById(): array
    {
        return collect($this->data['industries'] ?? [])
            ->filter(fn (array $industry): bool => filled($industry['id'] ?? null))
            ->keyBy('id')
            ->all();
    }
}
