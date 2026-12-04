<?php

namespace App\Livewire;

use Awcodes\Curator\Components\Modals\CuratorPanel as BaseCuratorPanel;
use Awcodes\Curator\Support\MediaScope;

/**
 * Curator's media browser modal with a filter on the kind of file (images or videos).
 */
class CuratorPanel extends BaseCuratorPanel
{
    private const array TYPE_FILTERS = [
        'image' => 'Afbeeldingen',
        'video' => "Video's",
    ];

    public string $typeFilter = '';

    /**
     * The filter options this picker can show: only kinds the field accepts.
     *
     * @return array<string, string>
     */
    public function getTypeFilterOptions(): array
    {
        $accepted = $this->showAll ? [] : $this->acceptedFileTypes;

        return array_filter(
            self::TYPE_FILTERS,
            fn (string $kind): bool => $this->typesOfKind($accepted, $kind) !== [],
            ARRAY_FILTER_USE_KEY,
        );
    }

    public function updatedTypeFilter(): void
    {
        $this->updatedSearch();
    }

    public function getMediaScope(): MediaScope
    {
        $scope = parent::getMediaScope();

        $kind = $this->typeFilter;

        if (! array_key_exists($kind, $this->getTypeFilterOptions())) {
            return $scope;
        }

        return new MediaScope(
            disk: $this->diskName,
            acceptedFileTypes: $this->typesOfKind($this->showAll ? [] : $this->acceptedFileTypes, $kind),
            directory: $this->settings['directory'] ?? null,
            isLimitedToDirectory: $this->isLimitedToDirectory,
            isTenantAware: (bool) $this->isTenantAware,
            tenantOwnershipRelationshipName: $this->tenantOwnershipRelationshipName,
        );
    }

    /**
     * The accepted types that belong to one kind; any type of that kind when the field accepts everything.
     *
     * @param  array<int, mixed>  $accepted
     * @return array<int, string>
     */
    private function typesOfKind(array $accepted, string $kind): array
    {
        $accepted = array_filter($accepted, fn (mixed $type): bool => is_string($type) && trim($type) !== '');

        if ($accepted === []) {
            return ["{$kind}/*"];
        }

        return array_values(array_filter(
            $accepted,
            fn (string $type): bool => str_starts_with(mb_strtolower(trim($type)), "{$kind}/"),
        ));
    }
}
