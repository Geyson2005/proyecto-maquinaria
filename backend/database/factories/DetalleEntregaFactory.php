<?php

namespace Database\Factories;

use App\Enums\CondicionEquipo;
use App\Models\DetalleAlquiler;
use App\Models\Entrega;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de detalle entrega y permite ajustar sus estados.
class DetalleEntregaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'entrega_id' => Entrega::factory(),
            'detalle_alquiler_id' => DetalleAlquiler::factory(),
            'condicion' => CondicionEquipo::Bueno->value,
            'accesorios' => 'Cuchara estándar',
            'observaciones' => null,
        ];
    }
}
