<?php

namespace Gamino\Panel\Support;

use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Illuminate\Database\Eloquent\Model;

class Panel
{
    public const string VERSION = '1.2.0';

    public static function version(): string
    {
        return self::VERSION;
    }

    public static function packagePath(string $path = ''): string
    {
        $base = dirname(__DIR__, 2);

        return $path === '' ? $base : $base.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }

    public static function prefix(): string
    {
        return trim((string) config('panel.prefix', 'admin'), '/');
    }

    public static function prefixedPath(string $path = ''): string
    {
        $prefix = self::prefix();
        $cleanPath = ltrim($path, '/');

        if ($prefix === '') {
            return '/'.$cleanPath;
        }

        return $cleanPath === '' ? '/'.$prefix : '/'.$prefix.'/'.$cleanPath;
    }

    /**
     * @return array<int, string>
     */
    public static function middleware(): array
    {
        $middleware = config('panel.middleware', ['web']);

        return is_array($middleware) ? $middleware : ['web'];
    }

    /**
     * @return class-string<Model>
     */
    public static function userModel(): string
    {
        /** @var class-string<Model> $model */
        $model = (string) config('panel.user_model', 'App\\Models\\User');

        return $model;
    }

    public static function moduleEnabled(string $module): bool
    {
        $key = strtolower($module);

        if ($key === 'core') {
            return true;
        }

        return (bool) config("panel.modules.{$key}", true);
    }

    /**
     * Whether multi-language content editing is currently enabled.
     */
    public static function isMultilingual(): bool
    {
        $supported = (array) config('locales.supported', []);
        if (count($supported) <= 1) {
            return false;
        }

        $default = (bool) config('locales.multilingual', false);

        if (self::moduleEnabled('settings') && app()->bound(SettingsService::class)) {
            try {
                $stored = app(SettingsService::class)->get('system.multilingual');
                if ($stored !== null) {
                    return (bool) $stored;
                }
            } catch (\Throwable) {
                // Ignore if settings table is not migrated yet
            }
        }

        return $default;
    }

    /**
     * Active locales for content forms (returns only default locale when single-language mode is active).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function contentLocales(): array
    {
        $supported = (array) config('locales.supported', [
            'fa' => ['name' => 'Persian', 'native' => 'فارسی', 'code' => 'FA', 'dir' => 'rtl', 'flag' => 'ir'],
        ]);

        if (self::isMultilingual()) {
            return $supported;
        }

        $activeKey = app()->getLocale();
        if (isset($supported[$activeKey])) {
            return [$activeKey => $supported[$activeKey]];
        }

        $defaultKey = (string) config('locales.default', array_key_first($supported));
        if (isset($supported[$defaultKey])) {
            return [$defaultKey => $supported[$defaultKey]];
        }

        $firstKey = (string) array_key_first($supported);

        return [$firstKey => $supported[$firstKey]];
    }

    /**
     * Resolve the active calendar system ('jalali' | 'gregorian') for a locale.
     */
    public static function calendarForLocale(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $settingKey = "system.calendar_{$locale}";

        if (self::moduleEnabled('settings') && app()->bound(SettingsService::class)) {
            try {
                $stored = app(SettingsService::class)->get($settingKey);
                if (in_array($stored, ['jalali', 'gregorian'], true)) {
                    return $stored;
                }
            } catch (\Throwable) {
                // Ignore if settings table is not migrated yet
            }
        }

        $configured = (string) config("locales.supported.{$locale}.calendar", $locale === 'fa' ? 'jalali' : 'gregorian');

        return $configured === 'jalali' ? 'jalali' : 'gregorian';
    }

    /**
     * Build a cache-busted URL for a published panel asset.
     */
    public static function asset(string $path): string
    {
        $relative = 'vendor/gamino-panel/'.ltrim($path, '/');
        $fullPath = public_path($relative);
        $url = asset($relative);

        if (is_file($fullPath)) {
            $mtime = @filemtime($fullPath);
            if ($mtime !== false) {
                return $url.'?v='.$mtime;
            }
        }

        return $url;
    }
}
