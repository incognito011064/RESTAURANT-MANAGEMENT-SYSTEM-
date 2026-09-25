<?php

namespace Database\Factories;

use App\Models\ReservationSeat;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ReservationFactory extends Factory
{
    public function definition(): array
    {
        return ['reservation_code' => 'RF-'.strtoupper(Str::random(8)), 'reservation_seat_id' => ReservationSeat::factory(), 'full_name' => fake()->name(), 'phone' => fake()->phoneNumber(), 'email' => fake()->safeEmail(), 'party_size' => fake()->numberBetween(1, 6), 'reservation_date' => fake()->dateTimeBetween('now', '+2 months')->format('Y-m-d'), 'reservation_time' => fake()->dateTimeBetween('17:00', '21:00')->format('H:i:s'), 'status' => 'pending', 'source' => 'website'];
    }
}
