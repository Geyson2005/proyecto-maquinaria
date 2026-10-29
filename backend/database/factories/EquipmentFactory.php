<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('EQ-####??')),
            'name' => Str::ucfirst(fake()->words(3, true)),
            'category_id' => EquipmentCategory::factory(),
            'brand' => fake()->company(),
            'model' => fake()->bothify('M-###'),
            'serial_number' => fake()->unique()->bothify('SN-########'),
            'description' => fake()->optional()->sentence(),
            'location' => fake()->city(),
            'status' => EquipmentStatus::Available->value,
            'daily_rate' => fake()->randomFloat(2, 50, 2000),
            'created_by' => User::factory(),
        ];
    }

    public function withoutSerial(): static
    {
        return $this->state(fn (array $attributes) => ['serial_number' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EquipmentStatus::Inactive->value]);
    }

    public function inMaintenance(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EquipmentStatus::Maintenance->value]);
    }

    public function damaged(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EquipmentStatus::Damaged->value]);
    }

    public function rented(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EquipmentStatus::Rented->value]);
    }
}
