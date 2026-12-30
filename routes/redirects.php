<?php

use Illuminate\Support\Facades\Route;

/*
 * 301's van de oude WordPress-site naar de nieuwe site. Paden die gelijk bleven
 * (/about, /contact, /cxbyex, /blog) staan hier niet in; de slash aan het eind
 * haalt public/.htaccess weg. Dit bestand moet vóór /work/{caseStudy} laden.
 */
$redirects = [
    '/blog-test' => '/blog',
    '/uncategorized/blog-1' => '/blog',
    '/uncategorized/blog-1-2' => '/blog',
    '/uncategorized/blog-3' => '/blog',
    '/uncategorized/blog-4' => '/blog',
    '/uncategorized/blog-5' => '/blog',
    '/category/uncategorized' => '/blog',

    '/vacatures' => '/jobs',
    '/vacatures/creatief-team' => '/jobs',
    '/vacatures/creatief-team-2' => '/jobs',
    '/vacatures/accountmanager' => '/jobs',
    '/vacatures/merkstrateeg' => '/jobs',
    '/vacatures/social-new-business-events-stagiaire' => '/jobs',
    '/vacatures/account-stagiaire' => '/jobs',
    '/category/vacatures' => '/jobs',

    '/work' => '/cases',
    '/work/the-dalmore-echoes-of-flow' => '/cases/the-dalmore-masterpieces',
    '/work/veloretti' => '/cases/veloretti-an-amsterdam-bicycle-story',
    '/work/nuon-ome-jan' => '/cases/nuon-vattenfall-ome-jan',
    '/work/hamburg-commercial-bank' => '/cases/hcob-clarity-is-capital',
    '/work/ouwehands' => '/cases/ouwehands-dierenpark',
    // /work/goat-global-warming-socks en /work/visit-twente: zelfde slug, via /work/{caseStudy}.

    // Naar /cases/knaap zodra die case online staat (fase 3).
    '/work/knaap-bigger' => '/cases',
    '/work/knaap-no-need-to-act-cool' => '/cases',

    // Geen eigen case meer.
    '/work/cortina-ebikes-for-cyclists' => '/cases',
    '/work/cortina-however-your-day-turns-out' => '/cases',
    '/work/goat-proudly-made-in-bangladesh' => '/cases',
    '/work/visit-oost' => '/cases',
    '/work/reflection-ride' => '/cases',
    '/work/loods-5' => '/cases',
    '/work/stichting-4-en-5-mei' => '/cases',
    '/work/utrecht-rainbow-festival' => '/cases',
    '/work/pisang-ambon' => '/cases',
    '/work/earth-line' => '/cases',
    '/work/family-flamingo' => '/cases',
];

foreach ($redirects as $from => $to) {
    Route::permanentRedirect($from, $to);
}

Route::permanentRedirect('/author/{path}', '/about')->where('path', '.*');
