<?php

namespace Database\Factories;

use App\Models\Alquiler;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de entrega y permite ajustar sus estados.
class EntregaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alquiler_id' => Alquiler::factory(),
            'fecha_entrega' => '2026-12-01',
            'entregado_por' => Usuario::factory(),
            'nombre_receptor' => 'Juan Pérez',
            'notas' => null,
        ];
    }
}
