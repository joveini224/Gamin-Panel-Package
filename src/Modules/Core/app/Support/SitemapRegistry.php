<?php

namespace Gamino\Panel\Modules\Core\Support;

use Closure;
use DateTimeInterface;

class SitemapRegistry
{
    /** @var array<string, Closure> */
    protected array $providers = [];

    public function addProvider(string $key, Closure $provider): self
    {
        $this->providers[$key] = $provider;

        return $this;
    }

    /**
     * @return array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public function urls(): array
    {
        $entries = [];

        foreach ($this->providers as $provider) {
            try {
                foreach ($provider() as $item) {
                    if (empty($item['loc'])) {
                        continue;
                    }

                    $lastmod = $item['lastmod'] ?? null;
                    if ($lastmod instanceof DateTimeInterface) {
                        $lastmod = $lastmod->format('c');
                    }

                    $entries[] = [
                        'loc' => (string) $item['loc'],
                        'lastmod' => is_string($lastmod) && $lastmod !== '' ? $lastmod : null,
                        'changefreq' => (string) ($item['changefreq'] ?? 'weekly'),
                        'priority' => (string) ($item['priority'] ?? '0.7'),
                    ];
                }
            } catch (\Throwable) {
                // Skip provider if table not migrated yet
            }
        }

        return $entries;
    }

    public function toXml(): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($this->urls() as $entry) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e($entry['loc']).'</loc>';
            if ($entry['lastmod'] !== null) {
                $lines[] = '    <lastmod>'.e($entry['lastmod']).'</lastmod>';
            }
            $lines[] = '    <changefreq>'.e($entry['changefreq']).'</changefreq>';
            $lines[] = '    <priority>'.e($entry['priority']).'</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines);
    }
}
