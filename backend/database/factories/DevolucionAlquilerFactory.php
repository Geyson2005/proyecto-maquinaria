<?php

namespace Database\Factories;

use App\Models\Alquiler;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de devolucion alquiler y permite ajustar sus estados.
class DevolucionAlquilerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alquiler_id' => Alquiler::factory(),
            'fecha_devolucion' => '2026-12-05',
            'registrado_por' => Usuario::factory(),
            'notas' => null,
        ];
    }
}
