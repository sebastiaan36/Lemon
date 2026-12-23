<?php

use App\Filament\Resources\AboutPageContents\Pages\ManageAboutPageContents;
use App\Models\AboutPageContent;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows the admin in Dutch while the site stays English', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/about')->assertOk();
    expect(app()->getLocale())->toBe('en');

    $this->get('/admin/about-page-contents')->assertOk()->assertSee('Wijzigingen opslaan');
    expect(app()->getLocale())->toBe('nl');
});

it('says in Dutch that a required field may not stay empty', function () {
    $this->actingAs(User::factory()->create());
    app()->setLocale('nl');

    Livewire::test(ManageAboutPageContents::class)
        ->fillForm(['hero_title' => ''])
        ->call('save')
        ->assertHasFormErrors(['hero_title' => 'required'])
        ->assertSee('mag niet leeg blijven');
});

it('turns a database error into a message under the field instead of a crash', function () {
    $this->actingAs(User::factory()->create());

    $previous = new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1048 Column 'growth_title_line1' cannot be null");
    $previous->errorInfo = ['23000', 1048, "Column 'growth_title_line1' cannot be null"];

    AboutPageContent::getSingleton();

    AboutPageContent::saving(function () use ($previous): void {
        throw new QueryException('mysql', 'update `about_page_contents` set `growth_title_line1` = ?', [null], $previous);
    });

    Livewire::test(ManageAboutPageContents::class)
        ->call('save')
        ->assertHasErrors(['data.growth_title_line1'])
        ->assertNotified('Opslaan lukt niet: er is een veld leeg');
});
