<?php

use App\Filament\Curator\Pages\ListMedia;
use App\Models\Media;
use App\Models\User;
use App\Support\MediaCacheWarmer;
use App\Support\VideoPoster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function makeMedia(array $attributes = []): Media
{
    return Media::query()->create(array_merge([
        'disk' => 'public',
        'directory' => '',
        'visibility' => 'public',
        'name' => 'voorbeeld',
        'path' => 'voorbeeld.mp4',
        'ext' => 'mp4',
        'type' => 'video/mp4',
        'size' => 1024,
        'title' => 'Voorbeeldvideo',
    ], $attributes));
}

it('renders the media library with the custom table', function () {
    makeMedia();

    Livewire::test(ListMedia::class)
        ->assertOk()
        ->assertCanSeeTableRecords(Media::query()->get());
});

it('can search media by file name', function () {
    $match = makeMedia(['name' => 'panda-video', 'path' => 'panda-video.mp4', 'title' => null]);
    $other = makeMedia(['name' => 'iets-anders', 'path' => 'iets-anders.mp4', 'title' => null]);

    Livewire::test(ListMedia::class)
        ->searchTable('panda')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('can filter media by type', function () {
    $video = makeMedia();
    $image = makeMedia(['name' => 'foto', 'path' => 'foto.jpg', 'ext' => 'jpg', 'type' => 'image/jpeg']);

    Livewire::test(ListMedia::class)
        ->filterTable('type', 'video')
        ->assertCanSeeTableRecords([$video])
        ->assertCanNotSeeTableRecords([$image]);
});

it('does not try to generate thumbnails for videos', function () {
    $video = makeMedia();

    expect(MediaCacheWarmer::warm($video))->toBeFalse();
});

it('switches the media type with the quick buttons', function () {
    $video = makeMedia();
    $image = makeMedia(['name' => 'foto', 'path' => 'foto.jpg', 'ext' => 'jpg', 'type' => 'image/jpeg']);

    Livewire::test(ListMedia::class)
        ->assertSee('Afbeeldingen')
        ->call('setMediaTypeFilter', 'image')
        ->assertCanSeeTableRecords([$image])
        ->assertCanNotSeeTableRecords([$video])
        ->call('setMediaTypeFilter', 'video')
        ->assertCanSeeTableRecords([$video])
        ->assertCanNotSeeTableRecords([$image])
        ->call('setMediaTypeFilter', '')
        ->assertCanSeeTableRecords([$video, $image])
        ->call('setMediaTypeFilter', 'bogus')
        ->assertCanSeeTableRecords([$video, $image]);
});

it('shows the generated poster as video thumbnail in the media library', function () {
    // Set after creating: the upload hooks (re)generate posters on create.
    $video = makeMedia();
    $video->forceFill(['custom_properties' => ['poster' => [
        640 => 'voorbeeld-poster-640w.webp',
        1280 => 'voorbeeld-poster-1280w.webp',
    ]]])->saveQuietly();

    Livewire::test(ListMedia::class)
        ->assertSeeHtml('poster="'.Storage::disk('public')->url('voorbeeld-poster-640w.webp').'"')
        ->assertSeeHtml('preload="none"');
});

it('picks the smallest poster that is wide enough', function () {
    $urls = fn (array $posters, int $min) => VideoPoster::thumbnailUrl(['disk' => 'public', 'custom_properties' => ['poster' => $posters]], $min);

    expect($urls([1280 => 'b.webp', 640 => 'a.webp'], 400))->toEndWith('/a.webp')
        ->and($urls([640 => 'a.webp', 1280 => 'b.webp'], 1000))->toEndWith('/b.webp')
        ->and($urls([640 => 'a.webp'], 2000))->toEndWith('/a.webp')
        ->and(VideoPoster::thumbnailUrl(['disk' => 'public', 'custom_properties' => []]))->toBeNull();
});
