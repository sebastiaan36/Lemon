<?php

use App\Models\CaseStudy;
use App\Models\Industry;
use App\Models\Job;
use App\Support\CheckedCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('replaces a sentence inside a field and skips a text an editor already changed', function () {
    $industry = Industry::factory()->create(['slug' => 'lifestyle', 'belief_body' => 'They’re declaring who they are.', 'why_lead' => 'Rewritten in the CMS.']);

    $skipped = (new CheckedCopy)->apply(['pages' => [
        ['table' => 'industries', 'where' => ['id' => $industry->id], 'column' => 'belief_body', 'find' => "They're declaring", 'replace' => 'They’re choosing'],
        ['table' => 'industries', 'where' => ['id' => $industry->id], 'column' => 'why_lead', 'find' => 'Old lead.', 'replace' => 'New lead.'],
    ]]);

    expect($industry->fresh()->belief_body)->toBe('They’re choosing who they are.')
        ->and($industry->fresh()->why_lead)->toBe('Rewritten in the CMS.')
        ->and($skipped)->toBe(['industries.why_lead: tekst niet gevonden']);
});

it('puts a case section in the block that holds its old title', function () {
    $case = CaseStudy::factory()->create([
        'slug' => 'visit-twente',
        'highlight_title' => 'Twente from a cow’s perspective',
        'story_title' => null,
    ]);

    (new CheckedCopy)->apply(['cases' => ['C08' => [
        'slug' => 'visit-twente',
        'old_titles' => ['campagne' => "Twente from a cow's perspective"],
        'campagne' => ['title' => 'Follow the cow. Find Twente', 'body' => 'For four weeks…'],
    ]]]);

    expect($case->fresh())
        ->highlight_title->toBe('Follow the cow. Find Twente')
        ->story_title->toBeNull();
});

it('loads the checked job listings', function () {
    Job::query()->create(['title' => 'Strateeg', 'slug' => 'strateeg', 'status' => 'published']);
    $data = json_decode(file_get_contents(database_path('data/copy-checked-2026-12-23.json')), true);

    (new CheckedCopy)->apply(['jobs' => $data['jobs']]);

    expect(Job::query()->where('slug', 'strateeg')->first())
        ->title->toBe('Strategist')
        ->job_title->toBe('Lemon is growing. And we’re looking for a strategist')
        ->tags->toBe(['Full-time', 'Amsterdam']);
});
