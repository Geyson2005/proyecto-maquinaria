<?php

namespace Database\Factories;

use App\Enums\CondicionEquipo;
use App\Enums\ResultadoDevolucion;
use App\Models\DetalleAlquiler;
use App\Models\DevolucionAlquiler;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de detalle devolucion y permite ajustar sus estados.
class DetalleDevolucionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'devolucion_alquiler_id' => DevolucionAlquiler::factory(),
            'detalle_alquiler_id' => DetalleAlquiler::factory(),
            'condicion' => CondicionEquipo::Bueno->value,
            'resultado' => ResultadoDevolucion::Bueno->value,
            'accesorios' => null,
            'elementos_faltantes' => null,
            'descripcion_dano' => null,
            'observaciones' => null,
        ];
    }

    public function requiereMantenimiento(): static
    {
        return $this->state(fn (array $attributes) => [
            'condicion' => CondicionEquipo::Regular->value,
            'resultado' => ResultadoDevolucion::RequiereMantenimiento->value,
            'observaciones' => 'Requiere cambio de aceite',
        ]);
    }

    public function danado(): static
    {
        return $this->state(fn (array $attributes) => [
            'condicion' => CondicionEquipo::Malo->value,
            'resultado' => ResultadoDevolucion::Danado->value,
            'descripcion_dano' => 'Daño en la cuchara',
        ]);
    }

    public function conElementosFaltantes(): static
    {
        return $this->state(fn (array $attributes) => [
            'resultado' => ResultadoDevolucion::Danado->value,
            'elementos_faltantes' => 'Falta la llave de ruedas',
        ]);
    }
}
