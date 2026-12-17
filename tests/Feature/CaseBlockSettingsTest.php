<?php

use App\Filament\Resources\Cases\Pages\EditCaseStudy;
use App\Models\CaseStudy;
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
