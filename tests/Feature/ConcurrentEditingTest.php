<?php

use App\Filament\Concerns\SavesOnlyChangedFields;
use App\Filament\Resources\AboutPageContents\Pages\ManageAboutPageContents;
use App\Filament\Resources\Cases\Pages\EditCaseStudy;
use App\Filament\Resources\CasesPageContents\Pages\ManageCasesPageContents;
use App\Filament\Resources\ContactPageContents\Pages\ManageContactPageContents;
use App\Filament\Resources\CxbyExPageContents\Pages\ManageCxbyExPageContents;
use App\Filament\Resources\HomepageContents\Pages\ManageHomepageContents;
use App\Filament\Resources\IndustriesPageContents\Pages\ManageIndustriesPageContents;
use App\Filament\Resources\JobsPageContents\Pages\ManageJobsPageContents;
use App\Models\AboutPageContent;
use App\Models\CasesPageContent;
use App\Models\CaseStudy;
use App\Models\ContactPageContent;
use App\Models\CxbyExPageContent;
use App\Models\HomepageContent;
use App\Models\IndustriesPageContent;
use App\Models\Industry;
use App\Models\JobsPageContent;
use App\Models\Media;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\Finder\Finder;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('keeps an image that was replaced while someone else had the About page open', function () {
    $graph = fn (string $name): string => (string) Media::query()->create([
        'disk' => 'public', 'directory' => null, 'visibility' => 'public',
        'name' => $name, 'path' => "{$name}.png", 'ext' => 'png',
        'type' => 'image/png', 'size' => 1, 'width' => 100, 'height' => 100,
    ])->id;
    [$old, $new] = [$graph('old-graph'), $graph('new-graph')];

    AboutPageContent::getSingleton()->update(['dimensions_image' => $old]);

    $openForm = Livewire::test(ManageAboutPageContents::class)->fillForm(['growth_body' => 'Changed copy']);

    AboutPageContent::getSingleton()->update(['dimensions_image' => $new, 'dimensions_image_alt' => 'New graph']);

    $openForm->call('save')->assertHasNoFormErrors();

    expect(AboutPageContent::getSingleton()->fresh())
        ->growth_body->toBe('Changed copy')
        ->dimensions_image->toBe($new)
        ->dimensions_image_alt->toBe('New graph');
});

it('keeps what someone else saved on every content page', function (string $page, string $model, string $mine = 'seo_title', string $theirs = 'meta_description') {
    $openForm = Livewire::test($page)->fillForm([$mine => 'Mine']);

    $model::getSingleton()->update([$theirs => 'Theirs']);

    $openForm->call('save')->assertHasNoFormErrors();

    expect($model::getSingleton()->fresh())
        ->{$mine}->toBe('Mine')
        ->{$theirs}->toBe('Theirs');
})->with([
    'home' => [ManageHomepageContents::class, HomepageContent::class],
    'about' => [ManageAboutPageContents::class, AboutPageContent::class],
    'cases' => [ManageCasesPageContents::class, CasesPageContent::class, 'editorial_text', 'contact_button_text'],
    'contact' => [ManageContactPageContents::class, ContactPageContent::class],
    'cxbyex' => [ManageCxbyExPageContents::class, CxbyExPageContent::class],
    'industries' => [ManageIndustriesPageContents::class, IndustriesPageContent::class],
    'jobs' => [ManageJobsPageContents::class, JobsPageContent::class],
]);

it('saves repeatedly from the same form, including clearing a field and changing it back', function () {
    $case = CaseStudy::factory()->published()->create(['name' => 'Original', 'seo_title' => 'SEO']);

    $form = Livewire::test(EditCaseStudy::class, ['record' => $case->getRouteKey()])
        ->fillForm(['seo_title' => null])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($case->fresh()->seo_title)->toBeNull();

    $case->fresh()->update(['meta_description' => 'Theirs']);

    $form->fillForm(['seo_title' => 'SEO'])->call('save')->assertHasNoFormErrors();
    expect($case->fresh())
        ->seo_title->toBe('SEO')
        ->meta_description->toBe('Theirs');
});

it('still saves a change after a first attempt was rejected', function () {
    $form = Livewire::test(ManageAboutPageContents::class)
        ->fillForm(['growth_body' => 'Changed copy', 'dimensions_image_alt' => str_repeat('a', 300)])
        ->call('save')
        ->assertHasFormErrors(['dimensions_image_alt']);

    $form->fillForm(['dimensions_image_alt' => 'Short'])->call('save')->assertHasNoFormErrors();

    expect(AboutPageContent::getSingleton()->fresh())
        ->growth_body->toBe('Changed copy')
        ->dimensions_image_alt->toBe('Short');
});

it('keeps industries that someone else changed or added while the Industries page was open', function () {
    [$first, $second, $removed] = Industry::query()->orderBy('sort_order')->get()->all();

    $form = Livewire::test(ManageIndustriesPageContents::class);
    $items = collect($form->get('data.industries'))
        ->reject(fn (array $item): bool => $item['id'] === $removed->id)
        ->map(fn (array $item): array => $item['id'] === $first->id ? [...$item, 'headline' => 'Mine'] : $item)
        ->all();

    $first->update(['why_lead' => 'Theirs']);
    $second->update(['headline' => 'Theirs too']);
    $added = Industry::factory()->create(['name' => 'Added meanwhile', 'sort_order' => 9]);

    $form->set('data.industries', $items)->call('save')->assertHasNoFormErrors();

    expect($first->fresh())->headline->toBe('Mine')->why_lead->toBe('Theirs')
        ->and($second->fresh()->headline)->toBe('Theirs too')
        ->and($added->fresh())->not->toBeNull()
        ->and($removed->fresh())->toBeNull();
});

it('leaves all industries alone when only a page text changes', function () {
    $before = Industry::query()->orderBy('id')->get()->toArray();

    Livewire::test(ManageIndustriesPageContents::class)
        ->fillForm(['hero_title' => 'Mine'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Industry::query()->orderBy('id')->get()->toArray())->toEqual($before);
});

it('protects every edit page of our own resources', function () {
    $pages = collect(Finder::create()->files()->in(app_path('Filament/Resources'))->path('Pages')->name('*.php'))
        ->map(fn ($file): string => 'App\\Filament\\Resources\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()))
        ->filter(fn (string $class): bool => is_subclass_of($class, EditRecord::class));

    expect($pages)->not->toBeEmpty();

    $pages->each(fn (string $class) => expect(class_uses_recursive($class))->toContain(SavesOnlyChangedFields::class));
});
