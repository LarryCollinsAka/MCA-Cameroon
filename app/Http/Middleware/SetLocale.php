<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Activates the language selected through the public URL.
 *
 * Supported locales: English (en) and French (fr).
 *
 * This middleware is applied to the public website's
 * language-prefixed routes, not the authenticated workspace.
 */
class SetLocale
{
    /**
     * Validate the requested locale and activate it for the current request.
     *
     * @param Request $request The incoming HTTP request.
     * @param Closure $next The next middleware or request handler.
     *
     * @return Response The resulting HTTP response.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     *         When the requested locale is unsupported.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Retrieve the locale supplied through the route parameter.
        $locale = $request->route('locale');

        // Restrict the public website to its officially supported languages.
        $supportedLocales = ['en', 'fr'];

        // Reject unsupported languages instead of silently selecting a fallback.
        if (! in_array($locale, $supportedLocales, true)) {
            abort(404);
        }

        // Set the active Laravel locale for this request.
        app()->setLocale($locale);

        return $next($request);
    }
}
