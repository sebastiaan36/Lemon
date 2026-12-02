<?php

use App\Filament\Resources\HomepageContents\Pages\ManageHomepageContents;
use App\Models\HomepageContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('turns the hero text into a line-by-line manifesto that ends in "That\'s what we call ..."', function () {
    $lines = explode("\n", HomepageContent::getSingleton()->hero_body_text);

    expect($lines)->toHaveCount(9)
        ->and($lines[0])->toBe('People love brands that live up to what they say and do.')
        ->and(end($lines))->toBe("That's what we call ...");
});

it('shows "Credible Creativity" as the statement in the yellow block', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->where('introStatement', 'Credible Creativity'));

    HomepageContent::getSingleton()->update(['intro_statement' => null]);

    $this->get('/')->assertInertia(fn ($page) => $page->where('introStatement', 'Credible Creativity'));
});

it('lets editors change the yellow statement', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageHomepageContents::class)
        ->assertFormFieldExists('intro_statement')
        ->fillForm(['intro_statement' => 'Credible Creativity!'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(HomepageContent::getSingleton()->fresh()->intro_statement)->toBe('Credible Creativity!');
});
