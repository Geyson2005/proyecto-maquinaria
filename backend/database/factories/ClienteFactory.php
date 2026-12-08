<?php

namespace Database\Factories;

use App\Enums\TipoDocumento;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de cliente y permite ajustar sus estados.
class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo_documento' => TipoDocumento::Dni->value,
            'numero_documento' => fake()->unique()->numerify('########'),
            'nombre' => fake()->name(),
            'nombre_contacto' => null,
            'telefono' => fake()->numerify('9########'),
            'email' => fake()->optional()->safeEmail(),
            'direccion' => fake()->optional()->streetAddress(),
            'notas' => null,
            'esta_activo' => true,
            'creado_por' => Usuario::factory(),
        ];
    }

    public function empresa(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_documento' => TipoDocumento::Ruc->value,
            'numero_documento' => fake()->unique()->numerify('20#########'),
            'nombre' => fake()->company(),
        ]);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'esta_activo' => false,
        ]);
    }
}
