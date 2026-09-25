<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ReservationSeatFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->words(2, true), 'capacity' => fake()->numberBetween(2, 12), 'description' => fake()->sentence(), 'is_active' => true];
    }
}
