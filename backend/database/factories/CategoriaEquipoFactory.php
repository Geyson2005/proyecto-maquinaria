<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

// Genera datos de ejemplo de categoria equipo y permite ajustar sus estados.
class CategoriaEquipoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => Str::ucfirst(fake()->unique()->words(2, true)),
            'descripcion' => fake()->optional()->sentence(),
            'esta_activo' => true,
            'creado_por' => Usuario::factory(),
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'esta_activo' => false,
        ]);
    }
}
