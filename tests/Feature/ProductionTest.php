<?php

use App\Models\Media;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('does not seed a demo administrator in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    app(DatabaseSeeder::class)->run();

    expect(User::query()->count())->toBe(0);
});

it('reports missing production settings without exposing secrets', function () {
    config(['app.debug' => true, 'services.bunny.stream.api_key' => 'private-test-key', 'services.bunny.stream.library_id' => null]);

    $this->artisan('site:check')
        ->expectsOutputToContain('LET OP Debug uit')
        ->expectsOutputToContain('LET OP Bunny Stream ingesteld')
        ->doesntExpectOutputToContain('private-test-key')
        ->assertFailed();
});

it('passes the offline checks for a configured release', function () {
    User::factory()->create();
    $this->app->detectEnvironment(fn () => 'production');
    config([
        'app.debug' => false,
        'app.url' => 'https://lemon.test',
        'session.secure' => true,
        'services.bunny.stream.api_key' => 'test-key',
        'services.bunny.stream.library_id' => '123',
        'services.bunny.stream.cdn_hostname' => 'stream.test',
    ]);

    $disk = Storage::fake('public');
    foreach (Media::where('disk', 'public')->pluck('path') as $path) {
        $disk->put($path, 'test');
    }

    $disk->makeDirectory('release/build');
    $this->app->usePublicPath($disk->path('release'));
    symlink($disk->path(''), public_path('storage'));
    $disk->put('release/build/app.js', '');
    $disk->put('release/build/theme.css', '');
    $disk->put('release/build/manifest.json', json_encode([
        'resources/js/app.ts' => ['file' => 'app.js'],
        'resources/css/filament/theme.css' => ['file' => 'theme.css'],
    ]));

    try {
        $this->artisan('site:check')->assertSuccessful();
        $disk->delete('release/build/app.js');
        $this->artisan('site:check')->expectsOutputToContain('LET OP Productiebuild compleet')->assertFailed();
    } finally {
        unlink(public_path('storage'));
    }
});
