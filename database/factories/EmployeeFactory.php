<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return ['employee_id' => 'RF-'.fake()->unique()->numerify('###'), 'first_name' => fake()->firstName(), 'middle_name' => fake()->optional()->firstName(), 'last_name' => fake()->lastName(), 'email' => fake()->unique()->safeEmail(), 'phone' => fake()->phoneNumber(), 'daily_rate' => fake()->randomFloat(2, 80, 300), 'hire_date' => fake()->date(), 'status' => 'active', 'qr_token' => Str::uuid(), 'emergency_name' => fake()->name(), 'emergency_phone' => fake()->phoneNumber()];
    }
}
