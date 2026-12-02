<?php

use App\Models\Industry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the aviation approach on its own page', function () {
    $this->get('/industries/aviation/approach')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('IndustryApproach')
            ->where('industryName', 'Aviation')
            ->where('industryUrl', '/industries#aviation')
            ->where('title', 'Our approach')
            ->where('intro', 'We navigate three interconnected areas that drive each other forward.')
            ->has('items', 3)
            ->where('items.0.title', 'Build the brand')
            ->has('items.0.bullets', 4));
});

it('has no approach page for industries without approach steps', function () {
    $this->get('/industries/financial-services/approach')->assertNotFound();
});

it('hides the approach page of a concept industry from guests', function () {
    Industry::query()->where('slug', 'aviation')->update(['status' => 'concept']);

    $this->get('/industries/aviation/approach')->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get('/industries/aviation/approach')
        ->assertOk();
});
