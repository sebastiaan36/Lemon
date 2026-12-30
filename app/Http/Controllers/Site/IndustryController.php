<?php

namespace App\Http\Controllers\Site;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\CaseStudy;
use App\Models\IndustriesPageContent;
use App\Models\Industry;
use Illuminate\Support\Collection;
use Inertia\Response;

class IndustryController extends Controller
{
    private const INSIGHTS_LIMIT = 3;

    public function __invoke(): Response
    {
        $content = IndustriesPageContent::getSingleton();

        $industries = Industry::query()
            ->when(! $this->canViewConcepts(), fn ($query) => $query->published())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Concept cases never show up on other pages, also not for admins.
        $cases = CaseStudy::query()
            ->whereKey($industries->pluck('impact_case_id')->filter()->unique()->values()->all())
            ->published()
            ->get(CaseStudy::CARD_COLUMNS)
            ->keyBy(fn (CaseStudy $case): string => (string) $case->getKey());

        $blogIds = $industries
            ->flatMap(fn (Industry $industry): array => $industry->insights_blogs ?? [])
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()
            ->values();

        $blogs = Blog::query()
            ->published()
            ->whereKey($blogIds->all())
            ->get(['id', 'title', 'slug', 'external_url', 'category'])
            ->keyBy(fn (Blog $blog): string => (string) $blog->getKey());

        primeMedia(
            $content->seo_image,
            $content->hero_bg_image,
            $content->cta_avatar,
            $cases->pluck('homepage_photo_id')->all(),
            $cases->pluck('homepage_video_id')->all(),
            $industries->pluck('impact_media')->all(),
            $industries->flatMap(fn (Industry $industry): array => collect($industry->proof_logos ?? [])->pluck('logo')->all())->all(),
        );

        $heroBgImage = mediaItem($content->hero_bg_image);

        return $this->page('Industries', [
            'heroTitle' => $content->hero_title,
            'heroDescription' => $content->hero_description,
            'heroBgImage' => $heroBgImage,
            'navLabel' => $content->nav_label,
            'ctaAvatar' => mediaUrl($content->cta_avatar),
            'seoTitle' => $content->seo_title,
            'industries' => $industries
                ->map(fn (Industry $industry): array => $this->industry($industry, $cases, $blogs))
                ->all(),
        ], $content->seo_title ?: 'Industries — Lemon Scented Tea', $content->meta_description, $heroBgImage['url'] ?? null, shareImage: mediaUrl($content->seo_image));
    }

    /**
     * The case in the proof block: its own image (or the case's homepage media),
     * linking to the case when it is published.
     *
     * @param  Collection<string, CaseStudy>  $cases
     * @return array{name: string|null, slug: string|null, photo: string|null, video: string|null, autoplayVideo: bool, touchpoints: array<int, string>}|null
     */
    private function impactCase(Industry $industry, Collection $cases): ?array
    {
        $case = $cases->get((string) $industry->impact_case_id);
        $media = mediaItem($industry->impact_media);

        if ($media !== null) {
            $isVideo = str_starts_with((string) $media['type'], 'video/');
            $photo = $isVideo ? null : $media['url'];
            $video = $isVideo ? $media['url'] : null;
        } elseif ($case !== null) {
            $photo = mediaUrl($case->homepage_photo_id);
            $video = mediaUrl($case->homepage_video_id);
        } else {
            return null;
        }

        if ($case === null && $photo === null && $video === null) {
            return null;
        }

        return [
            'name' => $case ? ($case->client_name ?: $case->name) : null,
            'slug' => $case?->slug,
            'photo' => $photo,
            'video' => $video,
            // Without a photo a video has to play by itself, else the card stays empty.
            'autoplayVideo' => $photo === null || (bool) $case?->autoplay_video,
            'touchpoints' => $case?->touchpoints ?? [],
        ];
    }

    /**
     * @param  Collection<string, CaseStudy>  $cases
     * @param  Collection<string, Blog>  $blogs
     * @return array<string, mixed>
     */
    private function industry(Industry $industry, Collection $cases, Collection $blogs): array
    {
        $insights = $this->insights($industry, $blogs);
        $secondaryLinksToInsights = $this->linksToInsights($industry->cta_secondary_text, $industry->cta_secondary_href);
        $showSecondary = $insights !== [] || ! $secondaryLinksToInsights;

        return [
            'name' => $industry->name,
            'slug' => $industry->slug,
            'headline' => $industry->headline,
            'whyTitle' => $industry->why_title,
            'whyLead' => $industry->why_lead,
            'whyBody' => $industry->why_body,
            'approachUrl' => $this->approachItems($industry) !== []
                ? route('industries.approach', $industry, absolute: false)
                : null,
            'approachButtonText' => $industry->approach_button_text ?: 'Discover our approach',
            'beliefTitle' => $industry->belief_title,
            'beliefBody' => $industry->belief_body,
            'beliefHighlight' => $industry->belief_highlight,
            'ctaText' => $industry->cta_text,
            'ctaPrimaryText' => $industry->cta_primary_text,
            'ctaPrimaryHref' => $industry->cta_primary_href,
            'ctaSecondaryText' => $showSecondary ? $industry->cta_secondary_text : null,
            'ctaSecondaryHref' => $showSecondary ? $industry->cta_secondary_href : null,
            'proofTitle' => $industry->proof_title,
            'proofLogosColor' => $industry->proof_logos_color->value,
            'proofLogos' => collect($industry->proof_logos ?? [])
                ->map(fn (array $item): array => [
                    'name' => $item['name'] ?? '',
                    'logo' => mediaUrl($item['logo'] ?? null),
                    ...mediaLogo($item['logo'] ?? null),
                ])
                ->filter(fn (array $item): bool => filled($item['logo']))
                ->values()
                ->all(),
            'impactTitle' => $industry->impact_title,
            'impactBody' => $industry->impact_body,
            'impactCase' => $this->impactCase($industry, $cases),
            'impactStats' => collect($industry->impact_stats ?? [])
                ->map(fn (array $stat): array => [
                    'value' => $stat['value'] ?? '',
                    'label' => $stat['label'] ?? '',
                ])
                ->filter(fn (array $stat): bool => filled($stat['value']))
                ->values()
                ->all(),
            'insightsTitle' => $industry->insights_title,
            'insights' => $insights,
        ];
    }

    /**
     * Losse, korte approach-pagina van een branche (feedback 01-12).
     */
    public function approach(Industry $industry): Response
    {
        abort_if($industry->status !== CaseStatus::Published && ! $this->canViewConcepts(), 404);

        $items = $this->approachItems($industry);
        abort_if($items === [], 404);

        $title = $industry->approach_title ?: 'Our approach';

        return $this->page('IndustryApproach', [
            'industryName' => $industry->name,
            'industryUrl' => route('industries', absolute: false).'#'.$industry->slug,
            'title' => $title,
            'intro' => $industry->approach_intro,
            'items' => $items,
            'ctaPrimaryText' => $industry->cta_primary_text ?: 'Get in touch',
            'ctaPrimaryHref' => $industry->cta_primary_href ?: '/contact',
        ], "{$title} — {$industry->name} — Lemon Scented Tea", $industry->approach_intro);
    }

    /**
     * @return list<array{title: string, subtitle: string|null, body: string|null, bullets: list<string>}>
     */
    private function approachItems(Industry $industry): array
    {
        return collect($industry->approach_items ?? [])
            ->map(fn (array $item): array => [
                'title' => $item['title'] ?? '',
                'subtitle' => $item['subtitle'] ?? null,
                'body' => $item['body'] ?? null,
                'bullets' => array_values(array_filter($item['bullets'] ?? [])),
            ])
            ->filter(fn (array $item): bool => filled($item['title']))
            ->values()
            ->all();
    }

    /**
     * Precies de in de backend gekozen (gepubliceerde) blogs, in selectievolgorde.
     * Niets gekozen = geen Insights-blok.
     *
     * @param  Collection<string, Blog>  $blogs
     * @return list<array{title: string, slug: string, url: string, external: bool, category: string|null}>
     */
    private function insights(Industry $industry, Collection $blogs): array
    {
        return collect($industry->insights_blogs ?? [])
            ->map(fn (mixed $id): ?Blog => $blogs->get((string) $id))
            ->filter()
            ->take(self::INSIGHTS_LIMIT)
            ->map(fn (Blog $blog): array => [
                'title' => $blog->title,
                'slug' => $blog->slug,
                'url' => $blog->cardUrl(),
                'external' => $blog->isExternal(),
                'category' => $blog->category,
            ])
            ->values()
            ->all();
    }

    /**
     * Is de knop een "View insights"-knop (naar het blog of het Insights-blok)?
     * Die verdwijnt als er bij de branche geen insights staan.
     */
    private function linksToInsights(?string $text, ?string $href): bool
    {
        $href = (string) $href;

        return str_contains(strtolower((string) $text), 'insight')
            || str_starts_with($href, '/blog')
            || str_contains($href, '#insights');
    }
}
