<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Closure;
use Gamino\Panel\Modules\Core\Support\SelectOptions;

/**
 * Adds a fluent toSelectOptions() helper to PHP Enums.
 */
trait HasSelectOptions
{
    /**
     * @param  Closure(static): (string|array<string, mixed>)|null  $formatter
     */
    public static function toSelectOptions(bool $encode = false, ?Closure $formatter = null): SelectOptions
    {
        return SelectOptions::fromEnum(static::class, $encode, $formatter);
    }
}
