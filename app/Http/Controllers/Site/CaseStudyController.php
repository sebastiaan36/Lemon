<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CasesPageContent;
use App\Models\CaseStudy;
use App\Support\CaseBlockSettings;
use App\Support\PageViews;
use App\Support\ServiceCategories;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Response;

class CaseStudyController extends Controller
{
    public function index(): Response
    {
        // Concepts are only previewable on their own URL, never listed (also not for admins).
        $cases = CaseStudy::query()
            ->published()
            ->inOverviewOrder()
            ->get(CaseStudy::CARD_COLUMNS);

        $pageContent = CasesPageContent::getSingleton();

        primeMedia($cases->pluck('homepage_photo_id')->all(), $cases->pluck('homepage_video_id')->all(), $pageContent->contact_avatar);

        $mappedCases = $cases->map(fn (CaseStudy $case): array => [
            'name' => $case->client_name ?: $case->name,
            'slug' => $case->slug,
            'photo' => mediaUrl($case->homepage_photo_id),
            'video' => mediaUrl($case->homepage_video_id),
            'autoplayVideo' => (bool) $case->autoplay_video,
            'touchpoints' => $case->touchpoints ?? [],
            'categories' => ServiceCategories::for($case->touchpoints),
        ])->all();

        return $this->page('cases/Index', [
            'cases' => $mappedCases,
            'editorial' => [
                'text' => $pageContent->editorial_text,
                'primaryButtonText' => $pageContent->primary_button_text,
                'primaryButtonUrl' => $pageContent->primary_button_url ?: '/',
                'contactButtonText' => $pageContent->contact_button_text,
                'contactButtonUrl' => $pageContent->contact_button_url ?: '/contact',
                'contactAvatar' => mediaUrl($pageContent->contact_avatar),
            ],
            'filterCategories' => collect(array_keys(ServiceCategories::CATEGORIES))
                ->filter(fn (string $category): bool => collect($mappedCases)
                    ->contains(fn (array $case): bool => in_array($category, $case['categories'], true)))
                ->values()
                ->all(),
        ], 'Cases — Lemon Scented Tea');
    }

    /**
     * All other published cases, starting with the one that follows the given case in the overview.
     *
     * @return Collection<int, CaseStudy>
     */
    private function casesAfter(CaseStudy $caseStudy): Collection
    {
        [$before, $after] = CaseStudy::query()
            ->published()
            ->whereKeyNot($caseStudy->getKey())
            ->inOverviewOrder()
            ->get([...CaseStudy::PREVIEW_COLUMNS, 'sort_order'])
            ->partition(fn (CaseStudy $case): bool => [$case->sort_order, $case->id] < [$caseStudy->sort_order, $caseStudy->id]);

        return $after->concat($before)->values();
    }

    public function show(CaseStudy $caseStudy): Response
    {
        abort_if($caseStudy->isConcept() && ! $this->canViewConcepts(), 404);

        if (! $caseStudy->isConcept()) {
            PageViews::record(request(), $caseStudy);
        }

        $moreCases = $this->casesAfter($caseStudy);

        primeMedia(
            $caseStudy->seo_image,
            $caseStudy->hero_media,
            $caseStudy->intro_logo,
            $caseStudy->highlight_media,
            $caseStudy->campaign_media,
            $caseStudy->story_media,
            $caseStudy->secondary_story_media,
            $caseStudy->gallery_items ?? [],
            $caseStudy->pre_callout_gallery_items ?? [],
            $caseStudy->story_images ?? [],
            $moreCases->pluck('homepage_photo_id')->all(),
            $moreCases->pluck('homepage_video_id')->all(),
        );

        $heroMedia = mediaUrl($caseStudy->hero_media);
        $heroMediaItem = mediaItem($caseStudy->hero_media);
        $heroMediaRatio = $heroMediaItem && $heroMediaItem['width'] && $heroMediaItem['height']
            ? round($heroMediaItem['width'] / $heroMediaItem['height'], 4)
            : null;

        $storyImages = collect($caseStudy->story_images ?? [])
            ->map(fn (mixed $id): array => ['image' => mediaUrl((string) $id)])
            ->filter(fn (array $item): bool => filled($item['image']))
            ->values()
            ->all();

        $galleryItems = mediaItems($caseStudy->gallery_items ?? []);
        $preCalloutGalleryItems = mediaItems($caseStudy->pre_callout_gallery_items ?? []);

        $moreCases = $moreCases->map(fn (CaseStudy $case): array => [
            'name' => $case->name,
            'slug' => $case->slug,
            'photo' => mediaUrl($case->homepage_photo_id),
            'video' => mediaUrl($case->homepage_video_id),
        ])->all();

        return $this->page('cases/Show', [
            'seoTitle' => $caseStudy->seo_title,
            'metaDescription' => $caseStudy->meta_description,
            'caseStudy' => [
                'name' => $caseStudy->name,
                'slug' => $caseStudy->slug,
                'clientName' => $caseStudy->client_name ?: $caseStudy->name,
                'accentColor' => $caseStudy->accent_color ?: '#0A7949',
                'styleVariant' => $caseStudy->style_variant ?: 1,
                'heroTitle' => $caseStudy->hero_title ?: $caseStudy->name,
                'heroTitleLines' => collect([
                    $caseStudy->hero_title_line_1,
                    $caseStudy->hero_title_line_2,
                    $caseStudy->hero_title_line_3,
                ])
                    ->filter(fn (?string $line): bool => filled($line))
                    ->values()
                    ->whenEmpty(fn ($lines) => $lines->push($caseStudy->hero_title ?: $caseStudy->name))
                    ->all(),
                'heroSubtitle' => $caseStudy->hero_subtitle ?: $caseStudy->client_name ?: $caseStudy->name,
                'heroMedia' => $heroMedia,
                'heroMediaRatio' => $heroMediaRatio,
                'heroDuration' => $caseStudy->hero_duration,
                'introLogo' => mediaUrl($caseStudy->intro_logo),
                'introLogoColor' => $caseStudy->intro_logo_color->value,
                'introLogoShape' => mediaLogo($caseStudy->intro_logo),
                'touchpoints' => $caseStudy->touchpoints ?? [],
                'overviewTitle' => $caseStudy->overview_title,
                'overviewBody' => $caseStudy->overview_body,
                'galleryItems' => $galleryItems,
                'highlightTitle' => $caseStudy->highlight_title,
                'highlightBody' => $caseStudy->highlight_body,
                'highlightMedia' => mediaUrl($caseStudy->highlight_media),
                'highlightButtonText' => $caseStudy->highlight_button_text,
                'campaignTitle' => $caseStudy->campaign_title,
                'campaignBody' => $caseStudy->campaign_body,
                'campaignMedia' => mediaUrl($caseStudy->campaign_media),
                'storyTitle' => $caseStudy->story_title,
                'storyBody' => $caseStudy->story_body,
                'storyMedia' => mediaUrl($caseStudy->story_media),
                'preCalloutTitle' => $caseStudy->pre_callout_title,
                'preCalloutBody' => $caseStudy->pre_callout_body,
                'preCalloutGalleryItems' => $preCalloutGalleryItems,
                'storyImages' => $storyImages,
                'calloutTitle' => $caseStudy->callout_title,
                'secondaryStoryMedia' => mediaUrl($caseStudy->secondary_story_media),
                'secondaryStoryBody' => $caseStudy->secondary_story_body,
                'secondaryStoryButtonText' => $caseStudy->secondary_story_button_text,
                'resultsHeading' => $caseStudy->results_heading ?: 'Results',
                'resultsStats' => $caseStudy->results_stats ?? [],
                'optionalPanelTitle' => $caseStudy->optional_panel_title,
                'optionalPanelBody' => $caseStudy->optional_panel_body,
                'optionalPanelButtonText' => $caseStudy->optional_panel_button_text,
                'blockSettings' => CaseBlockSettings::forPage($caseStudy->block_settings),
            ],
            'moreCases' => $moreCases,
        ], $caseStudy->seo_title ?: $caseStudy->name, $caseStudy->meta_description, $heroMedia, shareImage: mediaUrl($caseStudy->seo_image));
    }
}
