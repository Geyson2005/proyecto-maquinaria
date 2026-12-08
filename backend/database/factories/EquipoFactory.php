<?php

namespace Database\Factories;

use App\Enums\EstadoEquipo;
use App\Models\CategoriaEquipo;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

// Genera datos de ejemplo de equipo y permite ajustar sus estados.
class EquipoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => strtoupper(fake()->unique()->bothify('EQ-####??')),
            'nombre' => Str::ucfirst(fake()->words(3, true)),
            'categoria_id' => CategoriaEquipo::factory(),
            'marca' => fake()->company(),
            'modelo' => fake()->bothify('M-###'),
            'numero_serie' => fake()->unique()->bothify('SN-########'),
            'descripcion' => fake()->optional()->sentence(),
            'ubicacion' => fake()->city(),
            'estado' => EstadoEquipo::Disponible->value,
            'tarifa_diaria' => fake()->randomFloat(2, 50, 2000),
            'creado_por' => Usuario::factory(),
        ];
    }

    public function sinSerie(): static
    {
        return $this->state(fn (array $attributes) => ['numero_serie' => null]);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoEquipo::Inactivo->value]);
    }

    public function enMantenimiento(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoEquipo::Mantenimiento->value]);
    }

    public function danado(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoEquipo::Danado->value]);
    }

    public function alquilado(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoEquipo::Alquilado->value]);
    }
}
