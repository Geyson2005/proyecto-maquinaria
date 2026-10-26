<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_type' => DocumentType::Dni->value,
            'document_number' => fake()->unique()->numerify('########'),
            'name' => fake()->name(),
            'contact_name' => null,
            'phone' => fake()->numerify('9########'),
            'email' => fake()->optional()->safeEmail(),
            'address' => fake()->optional()->streetAddress(),
            'notes' => null,
            'is_active' => true,
            'created_by' => User::factory(),
        ];
    }

    public function company(): static
    {
        return $this->state(fn (array $attributes) => [
            'document_type' => DocumentType::Ruc->value,
            'document_number' => fake()->unique()->numerify('20#########'),
            'name' => fake()->company(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
