<?php

namespace Gamino\Panel\Modules\Core\Facades;

use Gamino\Panel\Modules\Core\Themes\ThemeManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string active()
 * @method static bool activate(string $slug)
 * @method static array<string, array<string, mixed>> discover(bool $fresh = false)
 * @method static array<string, string> options()
 * @method static void registerViewNamespace(?string $themeSlug = null)
 * @method static View view(string $view, array<string, mixed> $data = [])
 * @method static string asset(string $path)
 *
 * @see ThemeManager
 */
class Theme extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ThemeManager::class;
    }
}
