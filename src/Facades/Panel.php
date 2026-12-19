<?php

namespace Gamino\Panel\Facades;

use Gamino\Panel\Support\Panel as PanelSupport;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string packagePath(string $path = '')
 * @method static string prefix()
 * @method static string prefixedPath(string $path = '')
 * @method static array<int, string> middleware()
 * @method static class-string<\Illuminate\Database\Eloquent\Model> userModel()
 * @method static bool moduleEnabled(string $module)
 * @method static string asset(string $path)
 *
 * @see PanelSupport
 */
class Panel extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PanelSupport::class;
    }
}
