<?php

namespace Gamino\Panel\Modules\Menus\Enums;

use Gamino\Panel\Modules\Core\Traits\HasSelectOptions;

enum MenuItemType: string
{
    use HasSelectOptions;

    case Link = 'link';

    public function label(): string
    {
        return match ($this) {
            self::Link => __('menus::menus.item_types.link'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Link => 'primary',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
