<?php

namespace Gamino\Panel\Modules\Menus\Database\Factories;

use Gamino\Panel\Modules\Menus\Enums\MenuItemType;
use Gamino\Panel\Modules\Menus\Models\Menu;
use Gamino\Panel\Modules\Menus\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_id' => Menu::factory(),
            'parent_id' => null,
            'type' => MenuItemType::Link,
            'title' => fake()->words(2, true),
            'url' => '/'.fake()->slug(2),
            'target' => '_self',
            'icon' => null,
            'css_class' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
