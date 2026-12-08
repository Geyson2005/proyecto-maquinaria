<?php

namespace Database\Factories;

use App\Enums\EstadoAlquiler;
use App\Models\Alquiler;
use App\Models\Cliente;
use App\Models\Reserva;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de alquiler y permite ajustar sus estados.
class AlquilerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => 'ALQ-'.fake()->unique()->numerify('######'),
            'cliente_id' => Cliente::factory(),
            'fecha_inicio' => '2026-12-01',
            'fecha_devolucion_prevista' => '2026-12-05',
            'estado' => EstadoAlquiler::PendienteEntrega->value,
            'monto_total' => 1000,
            'origen_monto' => Alquiler::MONTO_MANUAL,
            'creado_por' => Usuario::factory(),
        ];
    }

    public function entreFechas(string $inicio, string $fin): static
    {
        return $this->state(fn (array $attributes) => ['fecha_inicio' => $inicio, 'fecha_devolucion_prevista' => $fin]);
    }

    public function activo(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoAlquiler::Activo->value]);
    }

    public function finalizado(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoAlquiler::Finalizado->value,
            'completado_en' => now(),
        ]);
    }

    public function cancelado(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoAlquiler::Cancelado->value,
            'cancelado_en' => now(),
            'cancelado_por' => Usuario::factory(),
            'motivo_cancelacion' => 'Cancelado en una prueba',
        ]);
    }

    public function desdeReserva(Reserva $reserva): static
    {
        return $this->state(fn (array $attributes) => [
            'reserva_id' => $reserva->id,
            'solicitud_alquiler_id' => $reserva->solicitud_alquiler_id,
            'cliente_id' => $reserva->cliente_id,
            'fecha_inicio' => $reserva->fecha_inicio->toDateString(),
            'fecha_devolucion_prevista' => $reserva->fecha_fin->toDateString(),
        ]);
    }
}
