<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Activates and remembers the language selected through the public URL.
 *
 * Supported languages are the ACTIVE rows of the locales table (English and
 * French until others are enabled in the CMS). This middleware applies to
 * public language-prefixed routes, not the authenticated workspace.
 */
class SetLocale
{
    /**
     * Validate the requested locale, activate it and remember the preference.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (! Locales::isActive($locale)) {
            abort(404);
        }

        app()->setLocale($locale);

        // Generated URLs never need the locale passed explicitly.
        \Illuminate\Support\Facades\URL::defaults(['locale' => $locale]);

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
