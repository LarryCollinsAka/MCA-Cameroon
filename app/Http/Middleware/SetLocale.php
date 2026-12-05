<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Activates and remembers the language selected through the public URL.
 *
 * Supported locales: English (en) and French (fr).
 *
 * This middleware applies to public language-prefixed routes,
 * not the authenticated administrative workspace.
 */
class SetLocale
{
    /**
     * Validate the requested locale, activate it and remember the preference.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @param  Closure  $next  The next middleware or request handler.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Retrieve the language supplied through the route parameter.
        $locale = $request->route('locale');

        // Restrict the public website to its supported languages.
        $supportedLocales = ['en', 'fr'];

        if (! in_array($locale, $supportedLocales, true)) {
            abort(404);
        }

        // Activate the selected language for the current request.
        app()->setLocale($locale);

        // Continue processing the requested public page.
        $response = $next($request);

        // Remember the explicitly selected language for future visits.
        $response->headers->setCookie(cookie(
            'site_locale',
            $locale,
            60 * 24 * 365,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $response;
    }
}
