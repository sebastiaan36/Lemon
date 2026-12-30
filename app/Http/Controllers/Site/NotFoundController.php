<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class NotFoundController extends Controller
{
    /** Paden met een eigen foutafhandeling, en bestanden: daar geen sitepagina. */
    private const EXCLUDED_PATHS = ['admin', 'admin/*', 'livewire*', 'webhooks/*', 'storage/*', 'build/*'];

    public static function handles(Request $request): bool
    {
        return ! $request->expectsJson()
            && ! $request->is(...self::EXCLUDED_PATHS)
            && pathinfo($request->path(), PATHINFO_EXTENSION) === '';
    }

    /**
     * De 404-pagina in de stijl van de site. Bij een onbekende URL draait de
     * web-middleware niet; menu en header krijgen hun gegevens daarom hier.
     */
    public function __invoke(Request $request): Response
    {
        Inertia::share(app(HandleInertiaRequests::class)->share($request));

        return $this->page('NotFound', [], 'Page not found', preloadImage: false, noindex: true)
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_NOT_FOUND);
    }
}
