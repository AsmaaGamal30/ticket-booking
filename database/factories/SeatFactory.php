<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Seat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Seat>
 */
class SeatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'seat_number' => fake()->unique()->bothify('?-####'),
            'status' => 'available',
            'held_until' => null,
        ];
    }

    /**
     * Indicate that the seat is on hold.
     */
    public function onHold(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'hold',
            'held_until' => now()->addMinutes(15),
        ]);
    }

    /**
     * Indicate that the seat is on hold and the hold has expired.
     */
    public function holdExpired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'hold',
            'held_until' => now()->subMinute(),
        ]);
    }

    /**
     * Indicate that the seat is booked.
     */
    public function booked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'booked',
        ]);
    }
}
