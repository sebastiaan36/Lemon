<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\CaseStudy;
use App\Models\Industry;
use App\Models\LegalPage;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class SitemapController extends Controller
{
    private const PAGES = ['home', 'about', 'cases.index', 'cxbyex', 'industries', 'blog.index', 'jobs', 'contact'];

    /**
     * All public pages, always up to date with what is published in the CMS.
     */
    public function __invoke(): Response
    {
        $urls = collect(self::PAGES)
            ->map(fn (string $name): array => ['loc' => route($name), 'lastmod' => null])
            ->concat($this->cases())
            ->concat($this->approachPages())
            ->concat($this->blogs())
            ->concat($this->legalPages());

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * @return Collection<int, array{loc: string, lastmod: string|null}>
     */
    private function cases(): Collection
    {
        return CaseStudy::query()->published()->inOverviewOrder()->get(['id', 'slug', 'updated_at'])
            ->toBase()
            ->map(fn (CaseStudy $case): array => [
                'loc' => route('cases.show', $case),
                'lastmod' => $case->updated_at?->toAtomString(),
            ]);
    }

    /**
     * Industries without approach items have no approach page.
     *
     * @return Collection<int, array{loc: string, lastmod: string|null}>
     */
    private function approachPages(): Collection
    {
        return Industry::query()->published()->orderBy('sort_order')->orderBy('id')->get(['id', 'slug', 'approach_items', 'updated_at'])
            ->toBase()
            ->filter(fn (Industry $industry): bool => collect($industry->approach_items)
                ->contains(fn (array $item): bool => filled($item['title'] ?? null)))
            ->map(fn (Industry $industry): array => [
                'loc' => route('industries.approach', $industry),
                'lastmod' => $industry->updated_at?->toAtomString(),
            ]);
    }

    /**
     * External insights redirect to their source, so they are left out.
     *
     * @return Collection<int, array{loc: string, lastmod: string|null}>
     */
    private function blogs(): Collection
    {
        return Blog::published()->latest('published_at')->latest()
            ->get(['id', 'slug', 'external_url', 'type', 'published_at', 'created_at', 'updated_at'])
            ->toBase()
            ->reject(fn (Blog $blog): bool => $blog->isExternal())
            ->map(fn (Blog $blog): array => [
                'loc' => route('blog.show', $blog),
                'lastmod' => $blog->updated_at?->toAtomString(),
            ]);
    }

    /**
     * @return Collection<int, array{loc: string, lastmod: string|null}>
     */
    private function legalPages(): Collection
    {
        $routes = [LegalPage::PRIVACY_STATEMENT => 'privacy', LegalPage::TERMS_AND_CONDITIONS => 'terms'];

        return LegalPage::query()->whereIn('slug', array_keys($routes))->orderBy('id')->get(['id', 'slug', 'updated_at'])
            ->toBase()
            ->map(fn (LegalPage $page): array => [
                'loc' => route($routes[$page->slug]),
                'lastmod' => $page->updated_at?->toAtomString(),
            ]);
    }
}
