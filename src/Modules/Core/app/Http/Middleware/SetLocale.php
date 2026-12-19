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
        $sessionLocale = $request->hasSession() ? $request->session()->get('locale') : null;

        if (is_string($sessionLocale) && in_array($sessionLocale, $supported, true)) {
            App::setLocale($sessionLocale);
        }

        return $next($request);
    }
}
