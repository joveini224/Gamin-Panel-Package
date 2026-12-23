<?php

namespace Gamino\Panel\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys((array) config('locales.supported', ['fa' => []]));

        // 1. Explicit query parameter (?lang=en)
        $queryLocale = $request->query('lang');
        if (is_string($queryLocale) && in_array($queryLocale, $supported, true)) {
            App::setLocale($queryLocale);
            if ($request->hasSession() && ! $request->expectsJson()) {
                $request->session()->put('locale', $queryLocale);
            }

            return $next($request);
        }

        // 2. API / Headless headers (X-Locale or Accept-Language)
        if ($request->expectsJson() || $request->is('api/*')) {
            $headerLocale = $request->header('X-Locale');
            if (is_string($headerLocale) && in_array($headerLocale, $supported, true)) {
                App::setLocale($headerLocale);

                return $next($request);
            }

            $preferred = $request->getPreferredLanguage($supported);
            if (is_string($preferred) && in_array($preferred, $supported, true)) {
                App::setLocale($preferred);

                return $next($request);
            }
        }

        // 3. Session locale
        $sessionLocale = $request->hasSession() ? $request->session()->get('locale') : null;
        if (is_string($sessionLocale) && in_array($sessionLocale, $supported, true)) {
            App::setLocale($sessionLocale);
        }

        return $next($request);
    }
}
