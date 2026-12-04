<?php

use App\Filament\Resources\IndustriesPageContents\Pages\ManageIndustriesPageContents;
use App\Models\CaseStudy;
use App\Models\IndustriesPageContent;
use App\Models\Industry;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows the seeded aviation industry with its approach and logos', function () {
    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Industries')
            ->where('heroTitle', 'Industries')
            ->where('heroBgImage', null)
            ->where('navLabel', 'Our industries')
            ->where('industries.0.slug', 'aviation')
            ->where('industries.0.approachUrl', '/industries/aviation/approach')
            ->where('industries.0.approachButtonText', 'Discover our approach')
            ->missing('industries.0.approachItems')
            ->where('industries.1.approachUrl', null)
            ->has('industries.0.proofLogos', 4)
            ->where('industries.1.slug', 'financial-services'));
});

it('hides concept industries and concept cases from guests', function () {
    Industry::query()->delete();

    $published = CaseStudy::factory()->published()->create(['name' => 'Open case']);
    $concept = CaseStudy::factory()->concept()->create(['name' => 'Secret case']);

    Industry::factory()->create([
        'name' => 'Retail',
        'sort_order' => 1,
        'impact_case_id' => (string) $published->id,
    ]);
    Industry::factory()->create([
        'name' => 'Travel',
        'sort_order' => 2,
        'impact_case_id' => (string) $concept->id,
    ]);
    Industry::factory()->concept()->create(['name' => 'Hidden industry', 'sort_order' => 3]);

    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('industries', 2)
            ->where('industries.0.name', 'Retail')
            ->where('industries.0.impactCase.slug', $published->slug)
            ->where('industries.1.impactCase', null))
        ->assertDontSee('Secret case')
        ->assertDontSee('Hidden industry');
});

it('shares published industries with the site menu', function () {
    $this->get('/contact')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('siteHeader.industries', 4)
            ->where('siteHeader.industries.0', ['name' => 'Aviation', 'slug' => 'aviation'])
            ->where('siteHeader.industries.1.slug', 'financial-services')
            ->where('siteHeader.industries.2.slug', 'hospitality')
            ->where('siteHeader.industries.3.slug', 'lifestyle'));

    Industry::query()->where('slug', 'financial-services')->first()->update(['status' => 'concept']);

    $this->get('/contact')
        ->assertInertia(fn ($page) => $page->has('siteHeader.industries', 3));
});

it('edits page texts and all industries from the Industries page editor', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(ManageIndustriesPageContents::class)
        ->assertOk()
        ->assertFormFieldExists('hero_title')
        ->assertFormFieldExists('hero_bg_image')
        ->assertFormFieldExists('cta_avatar')
        ->assertFormFieldExists('industries');

    $items = $component->get('data.industries');
    expect($items)->toHaveCount(4);

    // Aviation aanpassen, Lifestyle weghalen, Financial services bovenaan zetten, Retail toevoegen.
    $keys = array_keys($items);
    $aviation = $items[$keys[0]];
    $aviation['headline'] = 'Nieuwe aviation kop';
    $aviation['approach_items'] = array_values($aviation['approach_items']);
    $aviation['approach_items'][0]['title'] = 'Nieuwe stap';

    $new = [
        $keys[1] => $items[$keys[1]],
        $keys[0] => $aviation,
        $keys[2] => $items[$keys[2]],
        'new-item' => [
            'id' => null,
            'name' => 'Retail',
            'status' => 'published',
            'headline' => 'Retail kop',
        ],
    ];

    $component
        ->fillForm(['hero_title' => 'Onze branches'])
        ->set('data.industries', $new)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(IndustriesPageContent::getSingleton()->fresh()->hero_title)->toBe('Onze branches');

    $industries = Industry::query()->orderBy('sort_order')->get();
    expect($industries->pluck('slug')->all())->toBe(['financial-services', 'aviation', 'hospitality', 'retail'])
        ->and($industries[1]->headline)->toBe('Nieuwe aviation kop')
        ->and($industries[1]->approach_items[0]['title'])->toBe('Nieuwe stap')
        ->and($industries[1]->proof_logos)->toHaveCount(4)
        ->and(collect($industries[1]->proof_logos)->pluck('logo')->every(fn ($id) => is_string($id) && Media::query()->whereKey($id)->exists()))->toBeTrue();
});

it('passes the hero background video from the CMS', function () {
    Storage::disk('public')->put('hero.mp4', 'video-bytes');
    $video = Media::query()->create([
        'disk' => 'public', 'directory' => '', 'visibility' => 'public',
        'name' => 'hero', 'path' => 'hero.mp4', 'ext' => 'mp4', 'type' => 'video/mp4', 'size' => 11,
    ]);

    IndustriesPageContent::getSingleton()->update(['hero_bg_image' => $video->id]);

    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('heroBgImage.type', 'video')
            ->where('heroBgImage.url', fn (string $url) => str_ends_with($url, '.mp4')));
});

it('hides concept cases from industries also for logged-in admins', function () {
    Industry::query()->delete();

    $published = CaseStudy::factory()->published()->create(['name' => 'Open case']);
    $concept = CaseStudy::factory()->concept()->create(['name' => 'Secret case']);

    Industry::factory()->create(['name' => 'Retail', 'sort_order' => 1, 'impact_case_id' => (string) $published->id]);
    Industry::factory()->create(['name' => 'Travel', 'sort_order' => 2, 'impact_case_id' => (string) $concept->id]);

    $this->actingAs(User::factory()->create())
        ->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('industries.0.impactCase.slug', $published->slug)
            ->where('industries.1.impactCase', null));
});

it('shows the proof case with its own image, linking to the case', function () {
    Industry::query()->delete();
    Storage::fake('public');

    $case = CaseStudy::factory()->published()->create(['name' => 'Delta Air Lines', 'client_name' => null]);
    $image = Media::query()->create([
        'disk' => 'public', 'directory' => null, 'visibility' => 'public',
        'name' => 'delta-proof', 'path' => 'delta-proof.jpg', 'ext' => 'jpg',
        'type' => 'image/jpeg', 'size' => 1, 'title' => 'Delta proof',
    ]);

    Industry::factory()->create([
        'name' => 'Aviation',
        'impact_case_id' => (string) $case->id,
        'impact_media' => (string) $image->id,
        'impact_title' => 'Delta | Crew first',
    ]);

    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('industries.0.impactCase.slug', $case->slug)
            ->where('industries.0.impactCase.name', 'Delta Air Lines')
            ->where('industries.0.impactCase.photo', fn ($url) => str_contains((string) $url, 'delta-proof'))
            ->where('industries.0.impactCase.video', null)
            ->missing('industries.0.cases'));
});

it('shows a proof image without a case as an unlinked image', function () {
    Industry::query()->delete();
    Storage::fake('public');

    $image = Media::query()->create([
        'disk' => 'public', 'directory' => null, 'visibility' => 'public',
        'name' => 'hcob', 'path' => 'hcob.jpg', 'ext' => 'jpg',
        'type' => 'image/jpeg', 'size' => 1, 'title' => 'HCOB',
    ]);

    Industry::factory()->create(['name' => 'Financial services', 'impact_media' => (string) $image->id]);

    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('industries.0.impactCase.slug', null)
            ->where('industries.0.impactCase.photo', fn ($url) => filled($url)));
});

it('gives every seeded industry the same proof block with placeholder figures and logos', function () {
    $industries = Industry::query()->get();

    expect($industries)->not->toBeEmpty();

    foreach ($industries as $industry) {
        expect($industry->proof_title)->toBe('Proof that counts')
            ->and($industry->impact_stats)->toHaveCount(4)
            ->and($industry->proof_logos)->not->toBeEmpty();
    }
});
