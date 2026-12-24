<?php

use App\Filament\Resources\Cases\Pages\EditCaseStudy;
use App\Models\CaseStudy;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('passes default block settings to the case page', function () {
    $case = CaseStudy::factory()->published()->create(['block_settings' => null]);

    $settings = $this->get(route('cases.show', $case))
        ->assertOk()
        ->viewData('page')['props']['caseStudy']['blockSettings'];

    expect($settings['story'])->toBe(['textPosition' => 'right', 'overlay' => 0])
        ->and($settings['campaign'])->toBe(['textPosition' => 'right', 'overlay' => 0])
        ->and($settings['secondaryStory'])->toBe(['background' => null])
        ->and($settings['optionalPanel'])->toBe(['background' => null]);
});

it('passes the chosen block settings and drops unknown values', function () {
    $case = CaseStudy::factory()->published()->create([
        'block_settings' => [
            'story' => ['text_position' => 'left', 'overlay' => 40],
            'campaign' => ['text_position' => 'diagonal', 'overlay' => 250],
            'results' => ['background' => 'black'],
            'callout' => ['background' => 'pink'],
        ],
    ]);

    $settings = $this->get(route('cases.show', $case))
        ->viewData('page')['props']['caseStudy']['blockSettings'];

    expect($settings['story'])->toBe(['textPosition' => 'left', 'overlay' => 40])
        ->and($settings['campaign'])->toBe(['textPosition' => 'right', 'overlay' => 90])
        ->and($settings['results'])->toBe(['background' => 'black'])
        ->and($settings['callout'])->toBe(['background' => null]);
});

it('saves block settings from the case form', function () {
    $this->actingAs(User::factory()->create());
    $case = CaseStudy::factory()->published()->create();

    Livewire::test(EditCaseStudy::class, ['record' => $case->getRouteKey()])
        ->fillForm([
            'block_settings.story.text_position' => 'center',
            'block_settings.story.overlay' => 50,
            'block_settings.highlight.background' => 'black',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = $case->refresh()->block_settings;

    expect($settings['story']['text_position'])->toBe('center')
        ->and((int) $settings['story']['overlay'])->toBe(50)
        ->and($settings['highlight']['background'])->toBe('black');
});

it('allows four result stats on a case and shows all of them', function () {
    $this->actingAs(User::factory()->create());
    $case = CaseStudy::factory()->published()->create(['results_stats' => []]);
    $stat = fn (string $value, string $label): array => ['prefix' => null, 'value' => $value, 'suffix' => null, 'label' => $label];

    Livewire::test(EditCaseStudy::class, ['record' => $case->getRouteKey()])
        ->fillForm(['results_stats' => [
            $stat('23%', 'Brand awareness'),
            $stat('300%', 'Higher web traffic'),
            $stat('20', 'Roles filled'),
            $stat('5%', 'New business score'),
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get("/cases/{$case->slug}")
        ->assertInertia(fn ($page) => $page->has('caseStudy.resultsStats', 4)->where('caseStudy.resultsStats.2.label', 'Roles filled'));
});

it('passes the proportions of the hero video so mobile shows it uncropped', function () {
    $video = Media::create([
        'disk' => 'public',
        'directory' => 'media',
        'visibility' => 'public',
        'name' => 'hero',
        'path' => 'media/hero.mp4',
        'type' => 'video/mp4',
        'ext' => 'mp4',
        'size' => 100,
        'width' => 1920,
        'height' => 960,
        'title' => 'Hero',
    ]);

    $case = CaseStudy::factory()->published()->create(['hero_media' => $video->getKey()]);
    $withoutHero = CaseStudy::factory()->published()->create(['hero_media' => null]);

    expect($this->get(route('cases.show', $case))->viewData('page')['props']['caseStudy']['heroMediaRatio'])->toBe(2.0)
        ->and($this->get(route('cases.show', $withoutHero))->viewData('page')['props']['caseStudy']['heroMediaRatio'])->toBeNull();
});
