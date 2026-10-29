<?php

namespace Database\Factories;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

class AvailabilityBlockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-05',
            'reservation_item_id' => fake()->unique()->numberBetween(1, 9_000_000),
            'rental_item_id' => null,
            'maintenance_id' => null,
            'released_at' => null,
            'released_reason' => null,
        ];
    }

    public function between(string $start, ?string $end): static
    {
        return $this->state(fn (array $attributes) => ['start_date' => $start, 'end_date' => $end]);
    }

    public function openEnded(): static
    {
        return $this->state(fn (array $attributes) => ['end_date' => null]);
    }

    public function released(): static
    {
        return $this->state(fn (array $attributes) => [
            'released_at' => now(),
            'released_reason' => 'Liberado en una prueba',
        ]);
    }

    public function forRental(): static
    {
        return $this->state(fn (array $attributes) => [
            'reservation_item_id' => null,
            'rental_item_id' => fake()->unique()->numberBetween(1, 9_000_000),
            'maintenance_id' => null,
        ]);
    }

    public function forMaintenance(): static
    {
        return $this->state(fn (array $attributes) => [
            'reservation_item_id' => null,
            'rental_item_id' => null,
            'maintenance_id' => fake()->unique()->numberBetween(1, 9_000_000),
        ]);
    }
}
