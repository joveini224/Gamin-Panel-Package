<?php

namespace Gamino\Panel\Support;

use Illuminate\Database\Eloquent\Model;

class Panel
{
    public const string VERSION = '1.0.0';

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
