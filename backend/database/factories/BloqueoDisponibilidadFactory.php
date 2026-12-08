<?php

namespace Database\Factories;

use App\Models\Equipo;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de bloqueo disponibilidad y permite ajustar sus estados.
class BloqueoDisponibilidadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipo_id' => Equipo::factory(),
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-05',
            'detalle_reserva_id' => fake()->unique()->numberBetween(1, 9_000_000),
            'detalle_alquiler_id' => null,
            'mantenimiento_id' => null,
            'liberado_en' => null,
            'motivo_liberacion' => null,
        ];
    }

    public function entreFechas(string $inicio, ?string $fin): static
    {
        return $this->state(fn (array $attributes) => ['fecha_inicio' => $inicio, 'fecha_fin' => $fin]);
    }

    public function sinFechaFin(): static
    {
        return $this->state(fn (array $attributes) => ['fecha_fin' => null]);
    }

    public function liberado(): static
    {
        return $this->state(fn (array $attributes) => [
            'liberado_en' => now(),
            'motivo_liberacion' => 'Liberado en una prueba',
        ]);
    }

    public function paraAlquiler(): static
    {
        return $this->state(fn (array $attributes) => [
            'detalle_reserva_id' => null,
            'detalle_alquiler_id' => fake()->unique()->numberBetween(1, 9_000_000),
            'mantenimiento_id' => null,
        ]);
    }

    public function paraMantenimiento(): static
    {
        return $this->state(fn (array $attributes) => [
            'detalle_reserva_id' => null,
            'detalle_alquiler_id' => null,
            'mantenimiento_id' => fake()->unique()->numberBetween(1, 9_000_000),
        ]);
    }
}
