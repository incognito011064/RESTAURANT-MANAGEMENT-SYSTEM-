<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->name(), 'email' => fake()->safeEmail(), 'rating' => fake()->numberBetween(1, 5), 'review' => fake()->paragraph(), 'status' => 'pending', 'featured' => false, 'verified_customer' => false];
    }
}
