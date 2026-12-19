<?php

namespace Gamino\Panel\Modules\Menus\Database\Factories;

use Gamino\Panel\Modules\Menus\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(10, 9999),
            'location' => fake()->randomElement(['header', 'footer', 'sidebar', 'custom']),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
