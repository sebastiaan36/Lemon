<?php

use App\Filament\Resources\AboutPageContents\Pages\ManageAboutPageContents;
use App\Filament\Resources\CxbyExPageContents\Pages\ManageCxbyExPageContents;
use App\Models\AboutPageContent;
use App\Models\CaseStudy;
use App\Models\CxbyExPageContent;
use App\Models\User;
use App\Support\ServiceCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('takes the labels of the About case images from the linked case', function () {
    $sunny = CaseStudy::factory()->published()->create(['touchpoints' => ['Positioning', 'Design', 'Advertising', 'Social', 'CX', 'PR']]);

    AboutPageContent::getSingleton()->update([
        'growth_case_id' => (string) $sunny->id,
        'growth_tags' => ['Positioning', 'Visual identity', 'Activations'],
        'narrative_case_id' => null,
        'narrative_tags' => ['Eigen tag'],
    ]);

    $this->get('/about')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('growthTags', ['Positioning', 'Design', 'Advertising', 'Social', 'CX', 'PR'])
            ->where('narrativeTags', ['Eigen tag']));
});

it('links the CXbyEX case card to the linked case and uses its labels', function () {
    $delta = CaseStudy::factory()->published()->create(['touchpoints' => ['CX', 'EX', 'Spatial design', 'Experiential', 'Internal comms']]);

    CxbyExPageContent::getSingleton()->update(['case_id' => (string) $delta->id]);

    $this->get('/cxbyex')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('caseTags', ['CX', 'EX', 'Spatial design', 'Experiential', 'Internal comms'])
            ->where('caseUrl', route('cases.show', $delta, absolute: false)));
});

it('does not link the CXbyEX card to a concept case', function () {
    $concept = CaseStudy::factory()->concept()->create(['touchpoints' => ['CX']]);

    CxbyExPageContent::getSingleton()->update(['case_id' => (string) $concept->id]);

    $this->get('/cxbyex')->assertInertia(fn ($page) => $page->where('caseUrl', null));
});

it('groups case services into the three filter categories', function () {
    expect(ServiceCategories::for(['Positioning', 'cx']))->toBe(['Brand', 'Experience'])
        ->and(ServiceCategories::for(['Internal comms']))->toBe(['Employee'])
        ->and(ServiceCategories::for([]))->toBe([]);

    CaseStudy::query()->delete();
    CaseStudy::factory()->published()->create(['touchpoints' => ['Advertising', 'EX']]);

    $this->get('/cases')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filterCategories', ['Brand', 'Employee'])
            ->where('cases.0.categories', ['Brand', 'Employee']));
});

it('saves the linked cases from the About and CXbyEX editors', function () {
    $this->actingAs(User::factory()->create());

    $case = CaseStudy::factory()->published()->create();

    Livewire::test(ManageAboutPageContents::class)
        ->fillForm(['growth_case_id' => (string) $case->id, 'narrative_case_id' => (string) $case->id])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(ManageCxbyExPageContents::class)
        ->fillForm(['case_id' => (string) $case->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(AboutPageContent::getSingleton()->fresh()->growth_case_id)->toBe((string) $case->id)
        ->and(AboutPageContent::getSingleton()->fresh()->narrative_case_id)->toBe((string) $case->id)
        ->and(CxbyExPageContent::getSingleton()->fresh()->case_id)->toBe((string) $case->id);
});
