<?php

namespace Database\Factories;

use App\Enums\EstadoSolicitud;
use App\Enums\OrigenSolicitud;
use App\Models\Cliente;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de solicitud alquiler y permite ajustar sus estados.
class SolicitudAlquilerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => 'REQ-'.fake()->unique()->numerify('######'),
            'cliente_id' => Cliente::factory(),
            'inicio_solicitado' => '2026-12-01',
            'fin_solicitado' => '2026-12-05',
            'estado' => EstadoSolicitud::Pendiente->value,
            'origen' => OrigenSolicitud::Interno->value,
            'notas' => null,
            'creado_por' => Usuario::factory(),
        ];
    }

    public function entreFechas(string $inicio, string $fin): static
    {
        return $this->state(fn (array $attributes) => ['inicio_solicitado' => $inicio, 'fin_solicitado' => $fin]);
    }

    public function aprobada(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoSolicitud::Aprobada->value,
            'decidido_por' => Usuario::factory(),
            'decidido_en' => now(),
        ]);
    }

    public function rechazada(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoSolicitud::Rechazada->value,
            'motivo_decision' => 'Sin disponibilidad en el periodo',
            'decidido_por' => Usuario::factory(),
            'decidido_en' => now(),
        ]);
    }

    public function cancelado(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => EstadoSolicitud::Cancelado->value]);
    }

    public function desdeAsistente(): static
    {
        return $this->state(fn (array $attributes) => [
            'origen' => OrigenSolicitud::Asistente->value,
            'cliente_id' => null,
            'prospecto_nombre' => 'Cliente Prospecto',
            'prospecto_documento' => '20999999991',
            'prospecto_telefono' => '987654321',
            'prospecto_email' => 'prospecto@example.test',
            'clave_idempotencia' => fake()->unique()->uuid(),
        ]);
    }
}
