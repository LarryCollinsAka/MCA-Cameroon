<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects visitors from the website root to their preferred language.
 *
 * Resolution order:
 * 1. Previously saved language preference.
 * 2. Browser language preference.
 * 3. The default language configured in the CMS (or the application fallback).
 *
 * This middleware is intended for the root URL only.
 */
class RedirectToPreferredLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = Locales::codes();

        $savedLocale = $request->cookie('site_locale');

        if (! in_array($savedLocale, $supportedLocales, true)) {
            $savedLocale = null;
        }

        $browserLocale = $request->getPreferredLanguage($supportedLocales);

        $locale = $savedLocale ?? $browserLocale ?? Locales::defaultCode();

        $response = redirect()->to('/'.$locale);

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
