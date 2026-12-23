<?php

namespace Gamino\Panel\Modules\Settings\Facades;

use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed get(string $dotKey, mixed $default = null, ?string $locale = null)
 * @method static mixed getRaw(string $group, string $key, mixed $default = null)
 * @method static array<string, mixed> group(string $group, ?string $locale = null)
 * @method static void set(string $group, string $key, mixed $value, string $type = 'text', bool $translatable = false)
 * @method static void saveTab(string $group, array<string, mixed> $input)
 * @method static void clearCache()
 *
 * @see SettingsService
 */
class Settings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SettingsService::class;
    }
}
