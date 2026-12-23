<?php

namespace Gamino\Panel\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectWithHoneypot
{
    public const string FIELD_NAME = '_hp_website';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && filled($request->input(self::FIELD_NAME))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Spam detected.'], 422);
            }

            return back()->withErrors([self::FIELD_NAME => __('core::common.spam_detected')]);
        }

        return $next($request);
    }
}
