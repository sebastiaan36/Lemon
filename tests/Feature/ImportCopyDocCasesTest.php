<?php

use App\Enums\CaseStatus;
use App\Models\CaseStudy;
use App\Models\ContactPageContent;
use App\Models\CxbyExPageContent;
use App\Models\HomepageContent;
use App\Models\Industry;
use App\Models\Job;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Bus::withoutDispatchingAfterResponses();
    Storage::fake('public');

    $this->mediaDir = sys_get_temp_dir().'/copydoc-media-'.uniqid();
    File::ensureDirectoryExists($this->mediaDir);

    $image = imagecreatetruecolor(4, 3);
    foreach (['T01-01_hero.jpg', 'T01-03a_galerij.jpg', 'T01-06a_verhaal.jpg', 'logo_test.jpg'] as $file) {
        imagejpeg($image, "{$this->mediaDir}/{$file}");
    }
    File::put("{$this->mediaDir}/T01-04_aanpak_film.mp4", 'fake-video');
    File::put("{$this->mediaDir}/manifest.json", json_encode(['T01-04_aanpak_film.mp4' => ['width' => 1080, 'height' => 1920]]));

    $this->dataFile = 'storage/framework/testing/cases-copydoc-test.json';
    File::ensureDirectoryExists(dirname(base_path($this->dataFile)));
    File::put(base_path($this->dataFile), json_encode([
        'cases' => [[
            'id' => 'T01',
            'slug' => 'test-case',
            'name' => 'Test: Campaign',
            'client_name' => 'Test',
            'style_variant' => 2,
            'hero_title_lines' => ['Campaign', 'name'],
            'hero' => 'T01-01_hero.jpg',
            'logo' => 'logo_test.jpg',
            'touchpoints' => ['OOH', 'Social'],
            'overview_title' => 'Intro title',
            'overview_body' => 'Intro body',
            'gallery' => ['T01-03a_galerij.jpg'],
            'aanpak' => ['title' => 'Aanpak title', 'body' => 'Aanpak body', 'media' => 'T01-04_aanpak_film.mp4'],
            'campagne' => ['title' => 'Campagne title', 'body' => 'Campagne body', 'media' => null],
            'verhaal' => ['title' => 'Verhaal title', 'body' => 'Verhaal body', 'media' => ['T01-06a_verhaal.jpg']],
            'slot' => null,
            'results' => ['heading' => 'Results heading', 'stats' => [['prefix' => '+', 'value' => '6%', 'suffix' => null, 'label' => 'Awareness']]],
            'seo_title' => 'Test | Lemon Scented Tea',
            'meta_description' => 'Meta',
        ]],
        'alt' => ['T01-01_hero.jpg' => 'Hero alt text'],
    ]));
});

afterEach(function () {
    File::deleteDirectory($this->mediaDir);
    File::delete(base_path($this->dataFile));
});

it('creates a concept case with its media from the copy-doc data', function () {
    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();

    $case = CaseStudy::query()->where('slug', 'test-case')->sole();
    $hero = Media::query()->find($case->hero_media);
    $aanpakVideo = Media::query()->find($case->campaign_media);

    expect($case->status)->toBe(CaseStatus::Concept)
        ->and($case->hero_title_line_1)->toBe('Campaign')
        ->and($case->hero_title_line_2)->toBe('name')
        ->and($case->campaign_title)->toBe('Aanpak title')
        ->and($case->highlight_title)->toBeNull()
        ->and($case->story_title)->toBe('Campagne title')
        ->and($case->pre_callout_gallery_items)->toHaveCount(1)
        ->and($case->homepage_photo_id)->toBe($case->hero_media)
        ->and($case->homepage_video_id)->toBeNull()
        ->and($hero->alt)->toBe('Hero alt text')
        ->and($hero->path)->toBe('cases/t01-01-hero.jpg')
        ->and($aanpakVideo->type)->toBe('video/mp4')
        ->and($aanpakVideo->height)->toBe(1920);

    Storage::disk('public')->assertExists('cases/t01-04-aanpak-film.mp4');
});

it('updates an existing case without changing its status and reuses the media', function () {
    CaseStudy::factory()->create(['slug' => 'test-case', 'status' => CaseStatus::Published, 'overview_title' => 'Old']);

    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();
    $mediaCount = Media::query()->count();
    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();

    $case = CaseStudy::query()->where('slug', 'test-case')->sole();

    expect(CaseStudy::query()->count())->toBe(1)
        ->and($case->status)->toBe(CaseStatus::Published)
        ->and($case->overview_title)->toBe('Intro title')
        ->and(Media::query()->count())->toBe($mediaCount);
});

it('falls back to the highlight block when the approach has no image', function () {
    $data = json_decode(File::get(base_path($this->dataFile)), true);
    $data['cases'][0]['aanpak']['media'] = null;
    File::put(base_path($this->dataFile), json_encode($data));

    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();

    $case = CaseStudy::query()->where('slug', 'test-case')->sole();

    expect($case->highlight_title)->toBe('Aanpak title')
        ->and($case->campaign_title)->toBeNull()
        ->and($case->campaign_media)->toBeNull();
});

it('places the homepage videos on the header and the matching services', function () {
    File::put("{$this->mediaDir}/P01-01_header.mp4", 'fake-video');
    File::put("{$this->mediaDir}/P01-04_brand.mp4", 'fake-video');

    $content = HomepageContent::getSingleton();
    $content->services = [
        ['name' => 'Brand', 'description' => 'x', 'tags' => [], 'media' => null],
        ['name' => 'Experience', 'description' => 'y', 'tags' => [], 'media' => 'keep-me'],
    ];
    $content->saveQuietly();

    $data = json_decode(File::get(base_path($this->dataFile)), true);
    $data['homepage'] = ['hero' => 'P01-01_header.mp4', 'services' => ['Brand' => 'P01-04_brand.mp4']];
    File::put(base_path($this->dataFile), json_encode($data));

    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();

    $content = HomepageContent::getSingleton();

    expect(Media::query()->find($content->hero_bg_image)->path)->toBe('homepage/p01-01-header.mp4')
        ->and(Media::query()->find($content->services[0]['media'])->path)->toBe('homepage/p01-04-brand.mp4')
        ->and($content->services[1]['media'])->toBe('keep-me')
        ->and($content->services[0]['description'])->toBe('x');
});

it('places page media: cxbyex header and logos, contact team and industry proof', function () {
    File::put("{$this->mediaDir}/P03-01_header.mp4", 'fake-video');
    imagejpeg(imagecreatetruecolor(4, 3), "{$this->mediaDir}/P04-03_jan.jpg");

    $contact = ContactPageContent::getSingleton();
    $contact->team_members = [
        ['name' => 'Gijs', 'role' => 'Owner', 'phone' => '06', 'email' => 'g@example.test', 'photo' => 'old'],
        ['name' => 'Jorien', 'role' => 'Account manager', 'phone' => null, 'email' => null, 'photo' => 'old'],
    ];
    $contact->saveQuietly();
    $industry = Industry::query()->where('slug', 'aviation')->first() ?? Industry::factory()->create(['slug' => 'aviation']);

    $data = json_decode(File::get(base_path($this->dataFile)), true);
    $data['pages'] = [
        'cxbyex' => ['hero' => 'P03-01_header.mp4', 'brand_logos' => [['name' => 'Test', 'file' => 'logo_test.jpg']]],
        'contact' => ['team' => [['name' => 'Gijs', 'photo' => 'P04-03_jan.jpg'], ['name' => 'Jan', 'photo' => 'P04-03_jan.jpg']]],
        'industries' => ['aviation' => [
            'impact_case' => 'test-case',
            'impact_stats' => [['value' => '+4', 'label' => 'NPS']],
            'proof_logos' => [['name' => 'Test', 'file' => 'logo_test.jpg']],
        ]],
    ];
    File::put(base_path($this->dataFile), json_encode($data));

    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();

    $cxbyEx = CxbyExPageContent::getSingleton();
    $team = ContactPageContent::getSingleton()->team_members;
    $industry->refresh();
    $logo = Media::query()->find($industry->proof_logos[0]['logo']);

    expect(Media::query()->find($cxbyEx->hero_bg_image)->path)->toBe('pages/p03-01-header.mp4')
        ->and($cxbyEx->brand_logos[0]['name'])->toBe('Test')
        ->and(array_column($team, 'name'))->toBe(['Gijs', 'Jan'])
        ->and($team[0]['email'])->toBe('g@example.test')
        ->and($team[0]['photo'])->toBe($team[1]['photo'])
        ->and($team[1]['role'])->toBeNull()
        ->and($industry->impact_case_id)->toBe((string) CaseStudy::query()->where('slug', 'test-case')->value('id'))
        ->and($industry->impact_stats)->toBe([['value' => '+4', 'label' => 'NPS']])
        ->and($logo->alt)->toBe('Test logo')
        ->and($logo->directory)->toBe('logos');
});

it('shows a case on the homepage when the data marks it as featured', function () {
    $data = json_decode(File::get(base_path($this->dataFile)), true);
    $data['cases'][0]['featured'] = true;
    File::put(base_path($this->dataFile), json_encode($data));

    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();

    expect(CaseStudy::query()->where('slug', 'test-case')->sole()->is_featured)->toBeTrue();
});

it('replaces all jobs with the ones from the copy-doc and keeps the contact of a matching job', function () {
    Job::query()->create(['title' => 'Old', 'slug' => 'old-job', 'body' => '<p>x</p>', 'tags' => [], 'status' => CaseStatus::Published]);
    Job::query()->create(['title' => 'Strateeg', 'slug' => 'strateeg', 'body' => '<p>old</p>', 'tags' => [], 'status' => CaseStatus::Published, 'apply_contact_name' => 'Mail Yaël']);

    $data = json_decode(File::get(base_path($this->dataFile)), true);
    $data['jobs'] = [
        ['slug' => 'strateeg', 'title' => 'Strateeg', 'job_title' => 'Lemon zoekt een Strateeg', 'short_description' => 'Intro', 'body' => '<p>New</p>', 'tags' => ['Fulltime'], 'apply_email' => 'info@example.test'],
        ['slug' => 'creatief-team', 'title' => 'Creatief Team', 'job_title' => 'Lemon zoekt een Creatief Team', 'short_description' => null, 'body' => '<p>Team</p>', 'tags' => [], 'apply_email' => 'jan@example.test'],
    ];
    File::put(base_path($this->dataFile), json_encode($data));

    $this->artisan('cases:import-copydoc', ['media' => $this->mediaDir, '--data' => $this->dataFile])->assertSuccessful();

    $jobs = Job::query()->orderBy('sort_order')->get();

    expect($jobs->pluck('slug')->all())->toBe(['strateeg', 'creatief-team'])
        ->and($jobs[0]->body)->toBe('<p>New</p>')
        ->and($jobs[0]->apply_contact_name)->toBe('Mail Yaël')
        ->and($jobs[1]->apply_button_text)->toBe('Want this job?')
        ->and($jobs[1]->status)->toBe(CaseStatus::Published);
});
