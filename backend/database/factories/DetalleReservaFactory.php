<?php

namespace Database\Factories;

use App\Models\Equipo;
use App\Models\Reserva;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de detalle reserva y permite ajustar sus estados.
class DetalleReservaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reserva_id' => Reserva::factory(),
            'equipo_id' => Equipo::factory(),
        ];
    }
}
