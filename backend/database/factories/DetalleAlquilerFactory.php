<?php

namespace Database\Factories;

use App\Enums\EstadoDetalleAlquiler;
use App\Models\Alquiler;
use App\Models\Equipo;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de detalle alquiler y permite ajustar sus estados.
class DetalleAlquilerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alquiler_id' => Alquiler::factory(),
            'equipo_id' => Equipo::factory(),
            'estado' => EstadoDetalleAlquiler::PendienteEntrega->value,
        ];
    }

    public function entregado(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoDetalleAlquiler::Entregado->value,
            'fecha_entrega' => '2026-12-01',
        ]);
    }

    public function devuelto(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoDetalleAlquiler::Devuelto->value,
            'fecha_entrega' => '2026-12-01',
            'fecha_devolucion' => '2026-12-05',
        ]);
    }
}
