<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects visitors from the website root to their preferred language.
 *
 * Resolution order:
 * 1. Previously saved language preference.
 * 2. Browser language preference.
 * 3. Application fallback locale.
 *
 * This middleware is intended for the root URL only.
 */
class RedirectToPreferredLocale
{
    /**
     * Resolve the visitor's language and redirect to its public homepage.
     *
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only supported public website languages are accepted.
        $supportedLocales = ['en', 'fr'];

        // A saved preference takes precedence over browser settings.
        $savedLocale = $request->cookie('site_locale');

        if (! in_array($savedLocale, $supportedLocales, true)) {
            $savedLocale = null;
        }

        // Ask Symfony to negotiate the best supported browser language.
        $browserLocale = $request->getPreferredLanguage($supportedLocales);

        // Use the configured fallback if neither preference is available.
        $fallbackLocale = config('app.fallback_locale', 'en');

        if (! in_array($fallbackLocale, $supportedLocales, true)) {
            $fallbackLocale = 'en';
        }

        $locale = $savedLocale ?? $browserLocale ?? $fallbackLocale;

        // Redirect to the selected language's public homepage.
        $response = redirect()->to('/' . $locale);

        // Remember the resolved language for future visits.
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
