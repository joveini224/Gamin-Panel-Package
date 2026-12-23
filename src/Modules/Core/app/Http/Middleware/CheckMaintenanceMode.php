<?php

namespace Gamino\Panel\Modules\Core\Http\Middleware;

use Closure;
use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Gamino\Panel\Support\Panel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldBypass($request)) {
            return $next($request);
        }

        $enabled = false;
        $message = null;

        if (app()->bound(SettingsService::class)) {
            try {
                $settings = app(SettingsService::class);
                $enabled = (bool) $settings->get('system.maintenance_mode', false);
                $message = $settings->get('system.maintenance_message');
            } catch (\Throwable) {
                $enabled = false;
            }
        }

        if (! $enabled) {
            return $next($request);
        }

        return response()->view('core::errors.maintenance', [
            'message' => $message,
        ], 503);
    }

    protected function shouldBypass(Request $request): bool
    {
        if (auth()->check()) {
            return true;
        }

        $prefix = Panel::prefix();
        if ($prefix !== '' && ($request->is($prefix) || $request->is($prefix.'/*'))) {
            return true;
        }

        return $request->is('login', 'logout', 'locale/*', 'up', 'sitemap.xml', 'robots.txt');
    }
}
