<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\LegalPage;
use App\Support\RichContent;
use Inertia\Response;

class LegalPageController extends Controller
{
    public function privacy(): Response
    {
        return $this->show(LegalPage::PRIVACY_STATEMENT);
    }

    public function terms(): Response
    {
        return $this->show(LegalPage::TERMS_AND_CONDITIONS);
    }

    private function show(string $slug): Response
    {
        $page = LegalPage::query()->where('slug', $slug)->firstOrFail();

        return $this->page('Legal', [
            'title' => $page->title,
            'content' => RichContent::toSafeHtml($page->content),
        ], $page->seo_title ?: $page->title, $page->meta_description, preloadImage: false);
    }
}
