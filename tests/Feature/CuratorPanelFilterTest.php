<?php

use App\Livewire\CuratorPanel;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function panelMedia(string $name, string $type, string $ext): Media
{
    return Media::query()->create([
        'disk' => 'public',
        'directory' => null,
        'visibility' => 'public',
        'name' => $name,
        'path' => "{$name}.{$ext}",
        'ext' => $ext,
        'type' => $type,
        'size' => 1024,
        'title' => $name,
    ]);
}

function panelIds($component): array
{
    return collect($component->get('files'))->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
}

it('uses the custom panel for the curator-panel component', function () {
    expect(app('livewire.factory')->resolveComponentClass('curator-panel'))->toBe(CuratorPanel::class);
})->skip(fn () => ! app()->bound('livewire.factory'), 'Livewire factory not bound');

it('filters the media browser on images and videos', function () {
    $video = panelMedia('clip', 'video/mp4', 'mp4');
    $image = panelMedia('foto', 'image/jpeg', 'jpg');

    $panel = Livewire::test(CuratorPanel::class, ['settings' => [
        'diskName' => 'public',
        'acceptedFileTypes' => ['image/*', 'video/*'],
    ]]);

    expect(panelIds($panel))->toBe(collect([$video->id, $image->id])->map(fn ($id) => (string) $id)->sort()->values()->all())
        ->and($panel->instance()->getTypeFilterOptions())->toHaveKeys(['image', 'video']);

    $panel->set('typeFilter', 'video');
    expect(panelIds($panel))->toBe([(string) $video->id]);

    $panel->set('typeFilter', 'image');
    expect(panelIds($panel))->toBe([(string) $image->id]);

    $panel->set('typeFilter', '');
    expect(panelIds($panel))->toHaveCount(2);
});

it('hides the filter when a field accepts only one kind and ignores unknown values', function () {
    panelMedia('clip', 'video/mp4', 'mp4');
    $image = panelMedia('foto', 'image/jpeg', 'jpg');

    $panel = Livewire::test(CuratorPanel::class, ['settings' => [
        'diskName' => 'public',
        'acceptedFileTypes' => ['image/*'],
    ]]);

    expect($panel->instance()->getTypeFilterOptions())->toBe(['image' => 'Afbeeldingen']);

    $panel->set('typeFilter', 'video');
    expect(panelIds($panel))->toBe([(string) $image->id]);
});
