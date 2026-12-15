<?php

namespace App\Console\Commands;

use App\Enums\CaseStatus;
use App\Models\CaseStudy;
use App\Models\ContactPageContent;
use App\Models\CxbyExPageContent;
use App\Models\HomepageContent;
use App\Models\Industry;
use App\Models\Job;
use App\Models\Media;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

#[Signature('cases:import-copydoc {media : Map met de beeldbestanden (en manifest.json met afmetingen)} {--data=database/data/cases-copydoc.json : JSON met de cases uit de copy-doc} {--only=* : Alleen deze case-ID\'s, bijv. --only=C01}')]
#[Description('Zet de cases uit de copy-doc in het CMS, met het beeld uit de Drive-mappen. Bestaande cases (zelfde slug) worden bijgewerkt en houden hun status. Ook het beeld van de pagina\'s P01 t/m P09.')]
class ImportCopyDocCases extends Command
{
    private const string DIRECTORY = 'cases';

    /** @var array<string, array{width: ?int, height: ?int}> */
    private array $manifest = [];

    /** @var array<string, string> */
    private array $alts = [];

    private string $mediaPath;

    public function handle(): int
    {
        $this->mediaPath = rtrim((string) $this->argument('media'), '/');
        $data = json_decode(File::get(base_path((string) $this->option('data'))), true, flags: JSON_THROW_ON_ERROR);
        $manifestFile = "{$this->mediaPath}/manifest.json";
        $this->manifest = File::exists($manifestFile) ? json_decode(File::get($manifestFile), true, flags: JSON_THROW_ON_ERROR) : [];
        $this->alts = $data['alt'] ?? [];

        $only = (array) $this->option('only');
        $cases = collect($data['cases'])->filter(fn (array $case): bool => $only === [] || in_array($case['id'], $only, true));

        foreach ($cases as $case) {
            $caseStudy = $this->importCase($case);
            $this->info(sprintf('%s %s → /cases/%s (%s)', $case['id'], $caseStudy->wasRecentlyCreated ? 'aangemaakt' : 'bijgewerkt', $caseStudy->slug, $caseStudy->status->label()));
        }

        if ($only === [] && filled($data['homepage'] ?? null)) {
            $this->importHomepage($data['homepage']);
            $this->info('Homepage: hoofdvideo en services-video\'s bijgewerkt');
        }

        if ($only === [] && filled($data['pages'] ?? null)) {
            $this->importPages($data['pages']);
            $this->info('Pagina\'s: CXbyEX, Contact en Industries bijgewerkt');
        }

        if ($only === [] && filled($data['jobs'] ?? null)) {
            $this->importJobs($data['jobs']);
            $this->info(sprintf('Jobs: %d vacatures uit de copy-doc, de rest verwijderd', count($data['jobs'])));
        }

        return self::SUCCESS;
    }

    /**
     * Replaces all job listings with the ones from the copy-doc. A listing with the same
     * slug keeps its apply button and contact person, which the copy-doc does not cover.
     *
     * @param  array<int, array<string, mixed>>  $jobs
     */
    private function importJobs(array $jobs): void
    {
        $slugs = array_column($jobs, 'slug');

        Job::query()->whereNotIn('slug', $slugs)->get()->each->delete();

        foreach ($jobs as $index => $values) {
            $job = Job::query()->firstOrNew(['slug' => $values['slug']]);
            $job->fill([
                'title' => $values['title'],
                'job_title' => $values['job_title'],
                'short_description' => $values['short_description'],
                'body' => $values['body'],
                'tags' => $values['tags'],
                'apply_email' => $values['apply_email'],
                'status' => CaseStatus::Published,
                'sort_order' => $index,
            ]);
            $job->apply_button_text = filled($job->apply_button_text) ? $job->apply_button_text : 'Want this job?';
            $job->save();
        }
    }

    /**
     * @param  array<string, mixed>  $pages
     */
    private function importPages(array $pages): void
    {
        if (filled($pages['cxbyex'] ?? null)) {
            $cxbyEx = CxbyExPageContent::getSingleton();
            $cxbyEx->hero_bg_image = $this->media($pages['cxbyex']['hero'], 'pages');
            $cxbyEx->brand_logos = $this->logos($pages['cxbyex']['brand_logos']);
            $cxbyEx->save();
        }

        if (filled($pages['contact']['team'] ?? null)) {
            $contact = ContactPageContent::getSingleton();
            $current = collect($contact->team_members ?? [])->keyBy(fn (array $member): string => Str::lower($member['name'] ?? ''));

            $contact->team_members = collect($pages['contact']['team'])
                ->map(fn (array $member): array => [
                    ...($current->get(Str::lower($member['name'])) ?? ['role' => null, 'phone' => null, 'email' => null]),
                    'name' => $member['name'],
                    'photo' => $this->media($member['photo'], 'team'),
                ])
                ->all();
            $contact->save();
        }

        foreach ($pages['industries'] ?? [] as $slug => $values) {
            $industry = Industry::query()->where('slug', $slug)->first();

            if (! $industry) {
                $this->warn("Industry {$slug} niet gevonden");

                continue;
            }

            if (filled($values['impact_case'] ?? null)) {
                $industry->impact_case_id = (string) CaseStudy::query()->where('slug', $values['impact_case'])->value('id');
            }

            if (filled($values['impact_stats'] ?? null)) {
                $industry->impact_stats = $values['impact_stats'];
            }

            if (filled($values['proof_logos'] ?? null)) {
                $industry->proof_logos = $this->logos($values['proof_logos']);
            }

            $industry->save();
        }
    }

    /**
     * @param  array<int, array{name: string, file: string}>  $logos
     * @return array<int, array<string, string>>
     */
    private function logos(array $logos): array
    {
        return array_map(fn (array $logo): array => [
            'logo' => $this->media($logo['file'], 'logos', "{$logo['name']} logo"),
            'name' => $logo['name'],
        ], $logos);
    }

    /**
     * @param  array{hero?: string, services?: array<string, string>}  $homepage
     */
    private function importHomepage(array $homepage): void
    {
        $content = HomepageContent::getSingleton();

        if (filled($homepage['hero'] ?? null)) {
            $content->hero_bg_image = $this->media($homepage['hero'], 'homepage');
        }

        $content->services = collect($content->services ?? [])
            ->map(function (array $service) use ($homepage): array {
                $file = $homepage['services'][$service['name'] ?? ''] ?? null;

                return $file ? [...$service, 'media' => $this->media($file, 'homepage')] : $service;
            })
            ->all();

        $content->save();
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private function importCase(array $case): CaseStudy
    {
        $caseStudy = CaseStudy::query()->firstOrNew(['slug' => $case['slug']]);

        $hero = $this->media($case['hero']);
        $heroIsVideo = $this->isVideo($case['hero']);
        $homepagePhoto = filled($case['homepage_photo'] ?? null) ? $this->media($case['homepage_photo']) : null;
        $aanpak = $case['aanpak'];
        $aanpakMedia = filled($aanpak['media']) ? $this->media($aanpak['media']) : null;
        $lines = array_values($case['hero_title_lines']);

        $caseStudy->fill([
            'name' => $case['name'],
            'client_name' => $case['client_name'],
            'style_variant' => $case['style_variant'],
            'hero_title' => implode(' ', $lines),
            'hero_title_line_1' => $lines[0] ?? null,
            'hero_title_line_2' => $lines[1] ?? null,
            'hero_title_line_3' => $lines[2] ?? null,
            'hero_subtitle' => $case['client_name'],
            'hero_media' => $hero,
            'hero_duration' => null,
            'intro_logo' => $this->media($case['logo']),
            'touchpoints' => $case['touchpoints'],
            'overview_title' => $case['overview_title'],
            'overview_body' => $case['overview_body'],
            'gallery_items' => array_map(fn (string $file): string => $this->media($file), $case['gallery']),
            // Aanpak met beeld: het campagneblok (beeld met tekst). Zonder beeld: het highlight-blok.
            'highlight_title' => $aanpakMedia ? null : $aanpak['title'],
            'highlight_body' => $aanpakMedia ? null : $aanpak['body'],
            'highlight_media' => null,
            'highlight_button_text' => null,
            'campaign_title' => $aanpakMedia ? $aanpak['title'] : null,
            'campaign_body' => $aanpakMedia ? $aanpak['body'] : null,
            'campaign_media' => $aanpakMedia,
            'story_title' => $case['campagne']['title'],
            'story_body' => $case['campagne']['body'],
            'story_media' => filled($case['campagne']['media']) ? $this->media($case['campagne']['media']) : null,
            'pre_callout_title' => $case['verhaal']['title'],
            'pre_callout_body' => $case['verhaal']['body'],
            'pre_callout_gallery_items' => array_map(fn (string $file): string => $this->media($file), $case['verhaal']['media']),
            'story_images' => [],
            'callout_title' => null,
            'secondary_story_media' => filled($case['slot']) ? $this->media($case['slot']) : null,
            'secondary_story_body' => null,
            'secondary_story_button_text' => null,
            'results_heading' => $case['results']['heading'],
            'results_stats' => $case['results']['stats'],
            'optional_panel_title' => null,
            'optional_panel_body' => null,
            'optional_panel_button_text' => null,
            'homepage_video_id' => $heroIsVideo ? $hero : null,
            'homepage_photo_id' => $heroIsVideo ? $homepagePhoto : $hero,
            'autoplay_video' => $heroIsVideo && $homepagePhoto === null,
            'seo_title' => $case['seo_title'],
            'meta_description' => $case['meta_description'],
        ]);

        if (! $caseStudy->exists) {
            $caseStudy->status = CaseStatus::Concept;
            $caseStudy->is_featured = false;
            $caseStudy->show_in_menu = false;
            $caseStudy->sort_order = (int) substr($case['id'], 1) * 10;
        }

        if (array_key_exists('featured', $case)) {
            $caseStudy->is_featured = (bool) $case['featured'];
        }

        $caseStudy->save();

        return $caseStudy;
    }

    /**
     * Finds the media record for a Drive file, or stores the file and creates one.
     */
    private function media(string $file, string $directory = self::DIRECTORY, ?string $alt = null): string
    {
        $name = Str::slug(pathinfo($file, PATHINFO_FILENAME));
        $existing = Media::query()->where('directory', $directory)->where('name', $name)->value('id');

        if ($existing) {
            return (string) $existing;
        }

        $source = "{$this->mediaPath}/{$file}";

        if (! File::exists($source)) {
            throw new RuntimeException("Bestand ontbreekt: {$source}");
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $path = "{$directory}/{$name}.{$extension}";
        $disk = Storage::disk('public');
        $disk->putFileAs($directory, $source, "{$name}.{$extension}");
        $alt ??= $this->alts[$file] ?? null;

        $media = Media::query()->create([
            'disk' => 'public',
            'directory' => $directory,
            'visibility' => 'public',
            'name' => $name,
            'path' => $path,
            'ext' => $extension,
            'type' => $this->isVideo($file) ? "video/{$extension}" : (File::mimeType($source) ?: 'application/octet-stream'),
            'size' => File::size($source),
            'width' => $this->manifest[$file]['width'] ?? null,
            'height' => $this->manifest[$file]['height'] ?? null,
            'title' => $alt,
            'alt' => $alt,
        ]);

        return (string) $media->getKey();
    }

    private function isVideo(string $file): bool
    {
        return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['mp4', 'webm'], true);
    }
}
