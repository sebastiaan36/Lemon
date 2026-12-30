<?php

use App\Filament\Resources\Cases\Pages\ListCaseStudies;
use App\Models\CaseStudy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('allows guests to view a published case', function () {
    $case = CaseStudy::factory()->published()->create();

    $this->get(route('cases.show', $case))->assertOk();
});

it('uses Cases as the Filament case resource label', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ListCaseStudies::class)
        ->assertOk()
        ->assertSee('Cases')
        ->assertDontSee('Work');
});

it('returns 404 for guests viewing a concept case', function () {
    $case = CaseStudy::factory()->concept()->create();

    $this->get(route('cases.show', $case))->assertNotFound();
});

it('allows authenticated users to view a concept case', function () {
    $case = CaseStudy::factory()->concept()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('cases.show', $case))
        ->assertOk();
});

it('passes single case hero title lines as separate fields', function () {
    $case = CaseStudy::factory()->published()->create([
        'hero_title' => 'Legacy fallback',
        'hero_title_line_1' => 'First line',
        'hero_title_line_2' => 'Second line',
        'hero_title_line_3' => 'Third line',
    ]);

    $response = $this->get(route('cases.show', $case));

    $response->assertOk();

    expect($response->viewData('page')['props']['caseStudy']['heroTitleLines'])
        ->toBe(['First line', 'Second line', 'Third line']);
});

it('passes the editable pre-callout carousel block to the single case page', function () {
    $case = CaseStudy::factory()->published()->create([
        'pre_callout_title' => "See yourself in\na chimpanzee",
        'pre_callout_body' => 'The new brand narrative encourages people to visit.',
        'pre_callout_gallery_items' => [],
    ]);

    $response = $this->get(route('cases.show', $case));

    $response->assertOk();

    expect($response->viewData('page')['props']['caseStudy'])
        ->preCalloutTitle->toBe("See yourself in\na chimpanzee")
        ->preCalloutBody->toBe('The new brand narrative encourages people to visit.')
        ->preCalloutGalleryItems->toBe([]);
});

it('passes the chosen style variant to the single case page', function () {
    $case = CaseStudy::factory()->published()->create([
        'style_variant' => 2,
    ]);

    $response = $this->get(route('cases.show', $case));

    $response->assertOk();

    expect($response->viewData('page')['props']['caseStudy']['styleVariant'])->toBe(2);
});

it('defaults the style variant to the first kleurstelling', function () {
    $case = CaseStudy::factory()->published()->create();

    $response = $this->get(route('cases.show', $case));

    $response->assertOk();

    expect($response->viewData('page')['props']['caseStudy']['styleVariant'])->toBe(1);
});

it('hides concept cases from the homepage carousel for guests', function () {
    $published = CaseStudy::factory()->featured()->published()->create();
    $concept = CaseStudy::factory()->featured()->concept()->create();

    $response = $this->get('/');

    $response->assertOk();

    $slugs = collect($response->viewData('page')['props']['cases'])->pluck('slug');
    expect($slugs)->toContain($published->slug);
    expect($slugs)->not->toContain($concept->slug);
});

it('passes a result stat suffix to the single case page', function () {
    $case = CaseStudy::factory()->published()->create([
        'results_stats' => [
            ['prefix' => null, 'value' => '80', 'suffix' => 'k', 'label' => 'Free publicity'],
        ],
    ]);

    $response = $this->get(route('cases.show', $case));

    $response->assertOk();

    expect($response->viewData('page')['props']['caseStudy']['resultsStats'][0])
        ->toMatchArray(['value' => '80', 'suffix' => 'k']);
});

it('never lists concept cases on other pages, also not for logged-in admins', function () {
    $published = CaseStudy::factory()->published()->create(['is_featured' => true]);
    $concept = CaseStudy::factory()->concept()->create(['is_featured' => true]);

    $this->actingAs(User::factory()->create());

    $this->get(route('cases.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('cases', fn ($cases) => collect($cases)->pluck('slug')->contains($published->slug)
                && ! collect($cases)->pluck('slug')->contains($concept->slug)));

    $this->get(route('cases.show', $published))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('moreCases', fn ($cases) => ! collect($cases)->pluck('slug')->contains($concept->slug)));

    $this->get('/')
        ->assertOk()
        ->assertDontSee($concept->slug);

    // The concept itself stays previewable on its own URL.
    $this->get(route('cases.show', $concept))->assertOk();
});

it('offers all other published cases, starting with the next one in the overview', function (int $current, array $expected) {
    $cases = collect([30, 10, 20, 20])->map(fn (int $order, int $index) => CaseStudy::factory()->published()->create([
        'slug' => "case-{$index}",
        'sort_order' => $order,
        'is_featured' => $index === 0,
    ]));
    CaseStudy::factory()->concept()->create(['sort_order' => 25]);

    $this->get(route('cases.show', $cases[$current]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('moreCases', fn ($more) => collect($more)->pluck('slug')->all() === $expected));
})->with([
    'first' => [1, ['case-2', 'case-3', 'case-0']],
    'same sort order' => [2, ['case-3', 'case-0', 'case-1']],
    'last starts over' => [0, ['case-1', 'case-2', 'case-3']],
]);
