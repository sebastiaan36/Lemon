<?php

use App\Models\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('shows the site 404 page for unknown urls', function (string $url) {
    $this->get($url)
        ->assertNotFound()
        ->assertSee('<title inertia>Page not found — Lemon Scented Tea</title>', false)
        ->assertSee('noindex, nofollow', false)
        ->assertInertia(fn ($page) => $page
            ->component('NotFound')
            ->has('siteHeader.industries'));
})->with(['/this-does-not-exist', '/cases/unknown-case', '/blog/unknown-article', '/a/b/c']);

it('keeps the plain 404 for json, files and the admin', function () {
    $this->getJson('/this-does-not-exist')->assertNotFound()->assertJsonStructure(['message']);
    $this->get('/missing.jpg')->assertNotFound()->assertDontSee('NotFound');
    $this->get('/admin/unknown')->assertNotFound()->assertDontSee('"component":"NotFound"', false);
});

it('renames the dutch job slugs to english', function () {
    $migration = require collect(glob(database_path('migrations/*_rename_job_slugs_to_english.php')))->sole();

    DB::table('job_listings')->delete();

    foreach (['strateeg', 'account-manager', 'creatief-team', 'account-stagaire', 'social-new-business-events-stagiaire'] as $slug) {
        DB::table('job_listings')->insert(['title' => $slug, 'slug' => $slug, 'status' => 'published']);
    }

    $migration->up();

    expect(Job::query()->orderBy('id')->pluck('slug')->all())->toBe([
        'strategist', 'account-manager', 'creative-team', 'account-intern', 'social-new-business-events-intern',
    ]);

    $migration->down();

    expect(Job::query()->orderBy('id')->value('slug'))->toBe('strateeg');
});
