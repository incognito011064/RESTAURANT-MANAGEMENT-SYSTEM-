<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MenuItemFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return ['menu_category_id' => MenuCategory::factory(), 'name' => $name, 'slug' => Str::slug($name), 'description' => fake()->paragraph(), 'price' => fake()->randomFloat(2, 8, 90), 'ingredients' => fake()->words(5, true), 'dietary_tags' => [], 'preparation_time' => fake()->numberBetween(10, 45), 'featured' => false, 'available' => true, 'status' => 'active'];
    }
}
