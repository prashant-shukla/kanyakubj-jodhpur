<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public site is in Hindi or English; the admin panel stays in the app locale.
 *
 * ?lang=en or ?lang=hi switches and is remembered in a cookie.
 */
class SetSiteLocale
{
    public const LOCALES = ['hi', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $asked = $request->query('lang');

        if (in_array($asked, self::LOCALES, true)) {
            Cookie::queue(Cookie::make('site_lang', $asked, 60 * 24 * 365));
        }

        $choices = [
            $asked,
            $request->cookie('site_lang'),
            setting('localization.multi_language') ? setting('localization.default_language') : null,
        ];
        $valid = array_filter($choices, fn ($locale) => in_array($locale, self::LOCALES, true));

        app()->setLocale(reset($valid) ?: 'hi');

        return $next($request);
    }
}
