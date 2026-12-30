<?php

use App\Models\Blog;
use App\Models\CaseStudy;
use App\Models\Industry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** @return list<string> */
function sitemapUrls(): array
{
    $response = test()->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $urls = [];

    foreach (simplexml_load_string($response->getContent())->url as $url) {
        $urls[] = (string) $url->loc;
    }

    return $urls;
}

it('lists only published content, also for logged-in admins', function () {
    $case = CaseStudy::factory()->published()->create();
    $conceptCase = CaseStudy::factory()->concept()->create();
    $blog = Blog::query()->create(['title' => 'Published article', 'slug' => 'published-article', 'status' => 'published']);
    $externalBlog = Blog::query()->create(['title' => 'External', 'slug' => 'external', 'status' => 'published', 'external_url' => 'https://example.com/article']);
    $conceptBlog = Blog::query()->create(['title' => 'Concept article', 'slug' => 'concept-article', 'status' => 'concept']);

    $this->actingAs(User::factory()->create());

    expect(sitemapUrls())
        ->toContain(route('home'), route('cases.show', $case), route('blog.show', $blog), route('privacy'))
        ->not->toContain(route('cases.show', $conceptCase))
        ->not->toContain(route('blog.show', $conceptBlog))
        ->not->toContain(route('blog.show', $externalBlog))
        ->not->toContain(route('home.v2'));
});

it('only contains pages that open without a redirect', function () {
    CaseStudy::factory()->published()->create();
    Industry::query()->create(['name' => 'Aviation', 'slug' => 'aviation-test', 'status' => 'published', 'approach_items' => [['title' => 'Step one']]]);
    Industry::query()->create(['name' => 'Empty', 'slug' => 'empty-test', 'status' => 'published', 'approach_items' => []]);

    $urls = sitemapUrls();

    expect($urls)->toBe(array_values(array_unique($urls)))
        ->toContain(route('industries.approach', 'aviation-test'))
        ->not->toContain(route('industries.approach', 'empty-test'));

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
});

it('mentions the sitemap in robots.txt', function () {
    expect(file_get_contents(public_path('robots.txt')))
        ->toContain('Sitemap: https://lemonscentedtea.com/sitemap.xml');
});

it('keeps the Google Search Console verification tag on the homepage', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<meta name="google-site-verification" content="TAd1ybNmAKxEYJwBOyoEjfGtvmVoSXZBAhN-nlP0QN8">', false);
});
