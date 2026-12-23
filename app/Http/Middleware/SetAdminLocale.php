<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin panel is Dutch (the public site stays English): Filament's own
 * buttons and the validation messages follow the editors' language.
 */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('nl');

        return $next($request);
    }
}
