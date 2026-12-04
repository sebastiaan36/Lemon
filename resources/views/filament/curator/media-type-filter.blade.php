@php
    /** @var \App\Filament\Curator\Pages\ListMedia $livewire */
    $active = $livewire->getMediaTypeFilter();
    // In the grid view the buttons sit in the "Sort by" row that follows; without that row they get their own.
    $inSortRow = $livewire->layoutView === 'grid' && $records !== null && count($records) > 0;
@endphp

<div @class([
    'relative h-0 z-10' => $inSortRow,
    'flex justify-end px-4 py-3 border-b border-gray-200 dark:border-white/10' => ! $inSortRow,
])>
    <div @class(['absolute end-4 top-0 flex h-[3.75rem] items-center' => $inSortRow])>
        <x-filament::button.group>
            @foreach (\App\Filament\Curator\Pages\ListMedia::MEDIA_TYPE_BUTTONS as $value => $label)
                <x-filament::button
                    size="sm"
                    :color="$active === $value ? 'primary' : 'gray'"
                    wire:click="setMediaTypeFilter('{{ $value }}')"
                    :aria-pressed="$active === $value ? 'true' : 'false'"
                >
                    {{ $label }}
                </x-filament::button>
            @endforeach
        </x-filament::button.group>
    </div>
</div>
