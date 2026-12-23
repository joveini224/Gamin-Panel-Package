<?php

namespace Gamino\Panel\Modules\Core\Themes;

use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFacade;

class ThemeManager
{
    /** @var array<string, array<string, mixed>>|null */
    protected ?array $discovered = null;

    public function themesPath(): string
    {
        return rtrim((string) config('themes.path', base_path('themes')), DIRECTORY_SEPARATOR.'/');
    }

    public function fallbackTheme(): string
    {
        return (string) config('themes.fallback', 'default');
    }

    public function active(): string
    {
        $configured = (string) config('themes.default', $this->fallbackTheme());

        if (app()->bound(SettingsService::class)) {
            try {
                $stored = app(SettingsService::class)->get('system.active_theme');
                if (is_string($stored) && $stored !== '') {
                    return $stored;
                }
            } catch (\Throwable) {
                // Ignore if settings table is not migrated yet
            }
        }

        return $configured;
    }

    public function activate(string $slug): bool
    {
        $themes = $this->discover();
        if (! isset($themes[$slug])) {
            return false;
        }

        if (app()->bound(SettingsService::class)) {
            app(SettingsService::class)->set('system', 'active_theme', $slug, 'select', false);
        }

        $this->registerViewNamespace($slug);

        return true;
    }

    /**
     * Discover installed themes under config('themes.path').
     *
     * @return array<string, array<string, mixed>>
     */
    public function discover(bool $fresh = false): array
    {
        if (! $fresh && $this->discovered !== null) {
            return $this->discovered;
        }

        $basePath = $this->themesPath();
        $themes = [];

        if (is_dir($basePath)) {
            foreach (scandir($basePath) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                $dir = $basePath.DIRECTORY_SEPARATOR.$entry;
                if (! is_dir($dir)) {
                    continue;
                }

                $manifestFile = $dir.DIRECTORY_SEPARATOR.'theme.json';
                $meta = [];
                if (is_file($manifestFile)) {
                    $decoded = json_decode((string) file_get_contents($manifestFile), true);
                    if (is_array($decoded)) {
                        $meta = $decoded;
                    }
                }

                $themes[$entry] = [
                    'slug' => $entry,
                    'name' => (string) ($meta['name'] ?? ucfirst(str_replace(['-', '_'], ' ', $entry))),
                    'version' => (string) ($meta['version'] ?? '1.0.0'),
                    'description' => (string) ($meta['description'] ?? ''),
                    'author' => (string) ($meta['author'] ?? ''),
                    'screenshot' => $meta['screenshot'] ?? null,
                    'path' => $dir,
                    'views_path' => $dir.DIRECTORY_SEPARATOR.'views',
                ];
            }
        }

        $this->discovered = $themes;

        return $themes;
    }

    /**
     * Options array for select inputs.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->discover() as $slug => $meta) {
            $options[$slug] = $meta['name'];
        }

        if ($options === []) {
            $default = $this->fallbackTheme();
            $options[$default] = ucfirst($default);
        }

        return $options;
    }

    /**
     * Register the `theme::` Blade view namespace with active + fallback resolution.
     */
    public function registerViewNamespace(?string $themeSlug = null): void
    {
        $active = $themeSlug ?: $this->active();
        $fallback = $this->fallbackTheme();
        $basePath = $this->themesPath();

        $paths = [];
        $activeViews = $basePath.DIRECTORY_SEPARATOR.$active.DIRECTORY_SEPARATOR.'views';
        if (is_dir($activeViews)) {
            $paths[] = $activeViews;
        }

        if ($fallback !== $active) {
            $fallbackViews = $basePath.DIRECTORY_SEPARATOR.$fallback.DIRECTORY_SEPARATOR.'views';
            if (is_dir($fallbackViews)) {
                $paths[] = $fallbackViews;
            }
        }

        if ($paths !== []) {
            ViewFacade::replaceNamespace('theme', $paths);
        }
    }

    /**
     * Render a frontend view through the active theme with automatic fallback.
     *
     * @param  array<string, mixed>  $data
     */
    public function view(string $view, array $data = []): View
    {
        $this->registerViewNamespace();

        return ViewFacade::make("theme::{$view}", $data);
    }

    /**
     * Resolve an asset URL for the active theme (falling back to default theme if missing).
     */
    public function asset(string $path): string
    {
        $assetsDir = trim((string) config('themes.assets_dir', 'themes'), '/');
        $cleanPath = ltrim($path, '/');
        $active = $this->active();
        $fallback = $this->fallbackTheme();

        $activeRel = "{$assetsDir}/{$active}/{$cleanPath}";
        if (is_file(public_path($activeRel))) {
            $mtime = @filemtime(public_path($activeRel));

            return asset($activeRel).($mtime ? '?v='.$mtime : '');
        }

        $fallbackRel = "{$assetsDir}/{$fallback}/{$cleanPath}";
        if (is_file(public_path($fallbackRel))) {
            $mtime = @filemtime(public_path($fallbackRel));

            return asset($fallbackRel).($mtime ? '?v='.$mtime : '');
        }

        return asset($activeRel);
    }
}
