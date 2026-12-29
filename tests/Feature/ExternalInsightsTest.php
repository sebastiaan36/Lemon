<?php

use App\Enums\BlogType;
use App\Enums\CaseStatus;
use App\Filament\Resources\Blogs\Pages\CreateBlog;
use App\Models\Blog;
use App\Models\Industry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('imports Gijs\' articles and podcasts as external insights', function () {
    $insights = Blog::query()->whereNotNull('external_url')->get();

    expect($insights)->toHaveCount(6)
        ->and($insights->where('type', BlogType::Podcast))->toHaveCount(3)
        ->and($insights->every(fn (Blog $blog): bool => $blog->status === CaseStatus::Published && filled($blog->header_photo)))->toBeTrue()
        ->and($insights->where('type', BlogType::Podcast)->pluck('intro')->filter())->toBeEmpty();
});

it('lists external insights on the overview with a direct link to the source', function () {
    $this->get('/blog')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('blog/Index')
            ->has('blogs', 6)
            ->where('blogs.0.title', 'Lemon Scented Tea & Credible Creativity Event over succesvolle merken')
            ->where('blogs.0.url', 'https://marketingreport.nl/lemon-scented-tea-and-credible-creativity-evenement')
            ->where('blogs.0.external', true)
            ->where('blogs.0.type', 'Article')
            ->where('blogs.0.source', 'Marketing Report')
            ->where('blogs.1.type', 'Podcast')
            ->where('blogs.5.title', 'Maak een held van je merk met Gijsbregt Vijn')
            ->where('blogs.5.publishedAt', null));
});

it('keeps hidden (concept) articles off the site but available to editors', function () {
    $article = Blog::create([
        'title' => 'Eigen artikel voor later',
        'content' => '<p>Tekst</p>',
        'status' => CaseStatus::Concept,
        'published_at' => now(),
    ]);

    $this->get('/blog')->assertInertia(fn ($page) => $page->has('blogs', 6));
    $this->get('/blog/'.$article->slug)->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get('/blog/'.$article->slug)
        ->assertOk();
});

it('redirects the page of an external insight to its source', function () {
    $podcast = Blog::query()->where('source', 'Agency Runners')->sole();

    $this->get('/blog/'.$podcast->slug)->assertRedirect('https://open.spotify.com/episode/46yfyERilUtKFjVSUq8eoJ');
});

it('links industry insights straight to the external source', function () {
    $event = Blog::query()->where('external_url', 'https://marketingreport.nl/lemon-scented-tea-and-credible-creativity-evenement')->sole();

    Industry::query()->where('slug', 'aviation')->update(['insights_blogs' => json_encode([(string) $event->id])]);

    $this->get('/industries')
        ->assertInertia(fn ($page) => $page
            ->where('industries.0.insights.0.external', true)
            ->where('industries.0.insights.0.url', 'https://marketingreport.nl/lemon-scented-tea-and-credible-creativity-evenement'));
});

it('lets editors add a podcast with an external link', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateBlog::class)
        ->fillForm([
            'type' => BlogType::Podcast->value,
            'source' => 'Studio X',
            'external_url' => 'https://example.com/podcast',
            'title' => 'Nieuwe podcast',
            'slug' => 'nieuwe-podcast',
            'status' => CaseStatus::Published->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Blog::query()->where('slug', 'nieuwe-podcast')->sole())
        ->type->toBe(BlogType::Podcast)
        ->external_url->toBe('https://example.com/podcast')
        ->source->toBe('Studio X');
});
