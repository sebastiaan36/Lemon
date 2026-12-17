<?php

use App\Enums\LogoColor;
use App\Filament\Resources\Industries\Pages\EditIndustry;
use App\Models\CaseStudy;
use App\Models\ContactPageContent;
use App\Models\HomepageContent;
use App\Models\Industry;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => Bus::withoutDispatchingAfterResponses());

function logoMedia(string $name, ?int $width = 400, ?int $height = 100): Media
{
    return Media::query()->create([
        'disk' => 'public', 'directory' => null, 'visibility' => 'public',
        'name' => $name, 'path' => "{$name}.png", 'ext' => 'png',
        'type' => 'image/png', 'size' => 1, 'width' => $width, 'height' => $height,
    ]);
}

it('passes the logo colour and proportions of each industry', function () {
    Industry::query()->delete();

    Industry::factory()->create([
        'name' => 'Aviation',
        'proof_logos_color' => LogoColor::White,
        'proof_logos' => [
            ['logo' => (string) logoMedia('delta', 600, 100)->id, 'name' => 'Delta'],
            ['logo' => (string) logoMedia('svg-like', null, null)->id, 'name' => 'Unknown size'],
        ],
    ]);

    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('industries.0.proofLogosColor', 'white')
            ->where('industries.0.proofLogos.0.ratio', 6)
            ->where('industries.0.proofLogos.1.ratio', null));
});

it('keeps the current logo colours by default', function () {
    expect(Industry::factory()->create()->refresh()->proof_logos_color)->toBe(LogoColor::Yellow)
        ->and(CaseStudy::factory()->create()->refresh()->intro_logo_color)->toBe(LogoColor::Original);
});

it('passes the logo colour of the homepage and contact logo strips', function () {
    HomepageContent::getSingleton()->update(['client_logos_color' => LogoColor::Black]);
    ContactPageContent::getSingleton()->update(['client_logos_color' => LogoColor::Yellow]);

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('clientLogosColor', 'black'));
    $this->get(route('contact'))->assertInertia(fn ($page) => $page->where('clientLogosColor', 'yellow'));
});

it('passes the case intro logo colour and proportions', function () {
    $case = CaseStudy::factory()->published()->create([
        'intro_logo' => (string) logoMedia('client', 300, 100)->id,
        'intro_logo_color' => LogoColor::Black,
    ]);

    $caseStudy = $this->get(route('cases.show', $case))->viewData('page')['props']['caseStudy'];

    expect($caseStudy['introLogoColor'])->toBe('black')
        ->and($caseStudy['introLogoRatio'])->toBe(3.0);
});

it('saves the logo colour of an industry in the backend', function () {
    $this->actingAs(User::factory()->create());
    $industry = Industry::factory()->create();

    Livewire::test(EditIndustry::class, ['record' => $industry->getRouteKey()])
        ->fillForm(['proof_logos_color' => 'black'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($industry->refresh()->proof_logos_color)->toBe(LogoColor::Black);
});
