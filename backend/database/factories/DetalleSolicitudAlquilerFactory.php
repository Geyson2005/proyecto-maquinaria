<?php

namespace Database\Factories;

use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\SolicitudAlquiler;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de detalle solicitud alquiler y permite ajustar sus estados.
class DetalleSolicitudAlquilerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'solicitud_alquiler_id' => SolicitudAlquiler::factory(),
            'equipo_id' => Equipo::factory(),
            'categoria_id' => null,
            'cantidad' => 1,
        ];
    }

    public function paraCategoria(?CategoriaEquipo $categoria = null, int $cantidad = 2): static
    {
        return $this->state(fn (array $attributes) => [
            'equipo_id' => null,
            'categoria_id' => $categoria?->id ?? CategoriaEquipo::factory(),
            'cantidad' => $cantidad,
        ]);
    }
}
