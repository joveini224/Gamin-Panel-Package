<?php

namespace Gamino\Panel\Modules\Core\Http\Controllers;

use Gamino\Panel\Modules\Core\Support\SitemapRegistry;
use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class SeoController extends Controller
{
    public function sitemap(SitemapRegistry $registry): Response
    {
        return response($registry->toXml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $custom = null;
        if (app()->bound(SettingsService::class)) {
            try {
                $custom = app(SettingsService::class)->get('seo.robots_txt');
            } catch (\Throwable) {
                $custom = null;
            }
        }

        $content = is_string($custom) && trim($custom) !== ''
            ? $custom
            : "User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n";

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
