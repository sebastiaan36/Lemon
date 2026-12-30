<?php

use App\Filament\Curator\Pages\CreateMedia;
use App\Livewire\CuratorPanel;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    Bus::withoutDispatchingAfterResponses();
    $this->actingAs(User::factory()->create());
});

function uploadViaCreatePage(string $filename): Media
{
    Livewire::test(CreateMedia::class)
        ->fillForm(['file' => UploadedFile::fake()->image($filename, 20, 20)])
        ->call('create')
        ->assertHasNoFormErrors();

    return Media::query()->latest('created_at')->latest('id')->firstOrFail();
}

it('keeps the original file name, slugged, for uploads', function () {
    $media = uploadViaCreatePage('Volkswagen_-_Logo.jpg');

    expect($media->path)->toBe('volkswagen-logo.jpg')
        ->and($media->name)->toBe('volkswagen-logo');

    Storage::disk('public')->assertExists('volkswagen-logo.jpg');
});

it('empties the upload field after saving, so Filament does not trip over file details', function () {
    Livewire::test(CreateMedia::class)
        ->fillForm(['file' => UploadedFile::fake()->image('Banner.jpg', 20, 20)])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertSet('data.file', [])
        ->assertRedirect();
});

it('numbers duplicate names instead of overwriting', function () {
    $paths = collect(['Team Foto.jpg', 'Team Foto.jpg', 'team-foto.png'])
        ->map(fn (string $name): string => uploadViaCreatePage($name)->path)
        ->all();

    expect($paths)->toBe(['team-foto.jpg', 'team-foto-2.jpg', 'team-foto-3.png']);

    foreach ($paths as $path) {
        Storage::disk('public')->assertExists($path);
    }
});

it('removes Curator retry suffixes when several uploads collide in one second', function () {
    uploadViaCreatePage('Banner.jpg');

    expect(uploadViaCreatePage('Banner-1798632133-2.png')->path)->toBe('banner-2.png');
});

it('uses the title when the stored name is a uuid', function () {
    Storage::disk('public')->put('0b6e1c4e-2a3f-4c1d-9a8e-1f2e3d4c5b6a.jpg', 'x');

    $media = Media::query()->create([
        'disk' => 'public',
        'directory' => null,
        'visibility' => 'public',
        'name' => '0b6e1c4e-2a3f-4c1d-9a8e-1f2e3d4c5b6a',
        'path' => '0b6e1c4e-2a3f-4c1d-9a8e-1f2e3d4c5b6a.jpg',
        'ext' => 'jpg',
        'type' => 'image/jpeg',
        'size' => 1,
        'title' => 'Delta Air Lines crew',
    ]);

    expect($media->path)->toBe('delta-air-lines-crew.jpg');
});

it('keeps file names for uploads from the media browser modal', function () {
    $panel = Livewire::test(CuratorPanel::class, ['settings' => [
        'diskName' => 'public',
        'acceptedFileTypes' => ['image/*'],
        'shouldPreserveFilenames' => true,
        'isMultiple' => true,
    ]]);

    $panel->set('panelData.files_to_add', [UploadedFile::fake()->image('Kantoor Amsterdam.jpg', 20, 20)])
        ->callAction('addFiles');

    expect(Media::query()->pluck('path')->all())->toContain('kantoor-amsterdam.jpg');
});
