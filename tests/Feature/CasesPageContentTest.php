<?php

use App\Filament\Resources\CasesPageContents\Pages\ManageCasesPageContents;
use App\Models\CasesPageContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('passes the editable yellow block to the cases overview', function () {
    CasesPageContent::getSingleton()->update([
        'editorial_text' => 'Stories engage.',
        'primary_button_text' => 'About us',
        'primary_button_url' => '/about',
        'contact_button_text' => 'Say hi',
        'contact_button_url' => '/contact',
        'contact_avatar' => null,
    ]);

    $editorial = $this->get(route('cases.index'))
        ->assertOk()
        ->viewData('page')['props']['editorial'];

    expect($editorial)->toBe([
        'text' => 'Stories engage.',
        'primaryButtonText' => 'About us',
        'primaryButtonUrl' => '/about',
        'contactButtonText' => 'Say hi',
        'contactButtonUrl' => '/contact',
        'contactAvatar' => null,
    ]);
});

it('edits the yellow block in the backend', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageCasesPageContents::class)
        ->assertOk()
        ->fillForm([
            'editorial_text' => 'New copy',
            'contact_button_text' => 'Get in touch',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(CasesPageContent::getSingleton()->editorial_text)->toBe('New copy');
});
