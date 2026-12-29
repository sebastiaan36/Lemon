<?php

use App\Enums\CaseStatus;
use App\Filament\Resources\Industries\Pages\EditIndustry;
use App\Models\Blog;
use App\Models\Industry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeBlog(string $title, string $publishedAt, string $status = 'published'): Blog
{
    return Blog::create([
        'title' => $title,
        'category' => 'Branding',
        'status' => $status,
        'published_at' => $publishedAt,
    ]);
}

it('seeds the HCOB impact block for Financial services', function () {
    $industry = Industry::query()->where('slug', 'financial-services')->sole();

    expect($industry->impact_title)->toBe('HCOB | Trust Through Every Touchpoint')
        ->and($industry->impact_stats)->toHaveCount(4)
        ->and($industry->impact_stats[0])->toBe(['value' => '+23%', 'label' => 'Brand awareness'])
        ->and($industry->insights_title)->toBe('Insights');
});

it('gives Lifestyle its own client logos, topped up to four with placeholders', function () {
    expect(collect(Industry::query()->where('slug', 'lifestyle')->value('proof_logos'))->pluck('name')->all())
        ->toBe(['Cortina', 'Loods 5', 'Delta', 'Vattenfall']);
});

it('shows no insights and no View insights button when no blogs are chosen', function () {
    Blog::query()->delete();

    makeBlog('Nieuw', '2026-11-01');

    Industry::query()->where('slug', 'financial-services')->update([
        'insights_blogs' => json_encode([]),
        'cta_secondary_text' => 'View insights',
        'cta_secondary_href' => '/blog',
    ]);

    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('industries.1.slug', 'financial-services')
            ->has('industries.1.impactStats', 4)
            ->where('industries.1.impactStats.1', ['value' => '+400%', 'label' => 'Web traffic'])
            ->where('industries.1.insights', [])
            ->where('industries.1.ctaSecondaryText', null)
            ->where('industries.1.ctaSecondaryHref', null));
});

it('only offers published blogs in the insights picker', function () {
    Blog::query()->delete();

    makeBlog('Live blog', '2026-01-01');
    makeBlog('Concept blog', '2026-02-01', CaseStatus::Concept->value);

    $this->actingAs(User::factory()->create());

    Livewire::test(EditIndustry::class, [
        'record' => Industry::query()->where('slug', 'aviation')->sole()->getRouteKey(),
    ])->assertFormFieldExists('insights_blogs', fn ($field): bool => array_values($field->getOptions()) === ['Live blog']);
});

it('uses the chosen blogs in selection order when an industry picks them', function () {
    Blog::query()->delete();

    $first = makeBlog('Eerste keuze', '2025-01-01');
    $second = makeBlog('Tweede keuze', '2025-02-01');
    $concept = makeBlog('Concept', '2025-03-01', CaseStatus::Concept->value);
    makeBlog('Nieuwste', '2026-11-01');

    Industry::query()->where('slug', 'aviation')->update([
        'insights_blogs' => json_encode([(string) $second->id, (string) $concept->id, (string) $first->id]),
    ]);

    $this->get('/industries')
        ->assertInertia(fn ($page) => $page
            ->where('industries.0.slug', 'aviation')
            ->where('industries.0.insights', fn ($insights) => collect($insights)->pluck('title')->all() === ['Tweede keuze', 'Eerste keuze'])
            ->has('industries.0.impactStats', 4)
            ->where('industries.0.ctaSecondaryText', fn ($text) => $text !== null));
});
