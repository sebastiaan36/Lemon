<?php

use App\Filament\Resources\LegalPages\LegalPageResource;
use App\Filament\Resources\LegalPages\Pages\EditLegalPage;
use App\Models\LegalPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('renders the legal pages with the copy doc texts', function (string $url, string $title, string $text, string $metaTitle) {
    $this->get($url)
        ->assertOk()
        ->assertSee("<title inertia>{$metaTitle}</title>", false)
        ->assertInertia(fn ($page) => $page
            ->component('Legal')
            ->where('title', $title)
            ->where('content', fn (string $content): bool => str_contains($content, $text)));
})->with([
    'privacy' => ['/privacy-statement', 'Privacy statement', 'Our website sets these cookies', 'Privacy statement | Lemon Scented Tea'],
    'terms' => ['/terms-and-conditions', 'General Terms and Conditions of Lemon Scented Tea B.V.', 'Article 17. Applicable law and disputes', 'Terms and conditions | Lemon Scented Tea'],
]);

it('keeps the tables of the privacy statement', function () {
    $this->get('/privacy-statement')
        ->assertInertia(fn ($page) => $page->where('content', fn (string $content): bool => substr_count($content, '<table') === 5
            && str_contains($content, 'lemon_consent')
            && str_contains($content, '_ga_&lt;ID&gt;')));
});

it('leaves the internal to-do list out of the terms', function () {
    expect(LegalPage::query()->where('slug', LegalPage::TERMS_AND_CONDITIONS)->value('content'))
        ->not->toContain('Wat we nog nodig hebben')
        ->not->toContain('Concept algemene voorwaarden');
});

it('links both pages from the footer and the cookie banner', function () {
    $footer = file_get_contents(resource_path('js/components/SiteFooter.vue'));
    $banner = file_get_contents(resource_path('js/components/CookieConsent.vue'));

    expect($footer)->toContain('href="/privacy-statement"')->toContain('href="/terms-and-conditions"')
        ->and($banner)->toContain('href="/privacy-statement"');
});

it('lets editors update a legal page but not create or delete one', function () {
    $this->actingAs(User::factory()->create());
    $page = LegalPage::query()->where('slug', LegalPage::PRIVACY_STATEMENT)->firstOrFail();

    expect(LegalPageResource::canCreate())->toBeFalse()
        ->and(LegalPageResource::canDelete($page))->toBeFalse();

    Livewire::test(EditLegalPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['title' => 'Privacy statement (updated)'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->title)->toBe('Privacy statement (updated)');
});

it('saves an edit inside a table cell of the text editor', function () {
    $this->actingAs(User::factory()->create());
    $page = LegalPage::query()->where('slug', LegalPage::PRIVACY_STATEMENT)->firstOrFail();

    $component = Livewire::test(EditLegalPage::class, ['record' => $page->getKey()]);

    $path = collect(Arr::dot($component->get('data.content')))
        ->keys()
        ->filter(fn (string $key): bool => str_ends_with($key, '.text'))
        ->first(fn (string $key): bool => data_get($component->get('data.content'), 'content.'.explode('.', $key)[1].'.type') === 'table');

    expect(count(explode('.', "data.content.{$path}")))->toBeGreaterThan(10);

    $component->set("data.content.{$path}", 'Aangepaste cel')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->content)->toContain('Aangepaste cel')
        ->and(substr_count($page->content, '<table'))->toBe(5);
});
