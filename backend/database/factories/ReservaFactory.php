<?php

namespace Database\Factories;

use App\Enums\EstadoReserva;
use App\Models\Cliente;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de reserva y permite ajustar sus estados.
class ReservaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => 'RES-'.fake()->unique()->numerify('######'),
            'solicitud_alquiler_id' => null,
            'cliente_id' => Cliente::factory(),
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-05',
            'estado' => EstadoReserva::Activo->value,
            'creado_por' => Usuario::factory(),
        ];
    }

    public function entreFechas(string $inicio, string $fin): static
    {
        return $this->state(fn (array $attributes) => ['fecha_inicio' => $inicio, 'fecha_fin' => $fin]);
    }

    public function paraSolicitud(SolicitudAlquiler $solicitud): static
    {
        return $this->state(fn (array $attributes) => [
            'solicitud_alquiler_id' => $solicitud->id,
            'cliente_id' => $solicitud->cliente_id,
            'fecha_inicio' => $solicitud->inicio_solicitado->toDateString(),
            'fecha_fin' => $solicitud->fin_solicitado->toDateString(),
        ]);
    }

    public function cancelado(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoReserva::Cancelado->value,
            'cancelado_en' => now(),
            'cancelado_por' => Usuario::factory(),
            'motivo_cancelacion' => 'Cancelada en una prueba',
        ]);
    }

    public function convertida(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoReserva::Convertida->value]);
    }

    public function vencida(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoReserva::Vencida->value]);
    }
}
