<?php

namespace Database\Factories;

use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Models\DetalleDevolucion;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de incidencia y permite ajustar sus estados.
class IncidenciaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => 'INC-'.fake()->unique()->numerify('######'),
            'equipo_id' => Equipo::factory(),
            'tipo' => TipoIncidencia::Dano->value,
            'gravedad' => GravedadIncidencia::Media->value,
            'descripcion' => 'Fuga de aceite en el brazo hidráulico',
            'estado' => EstadoIncidencia::Abierta->value,
            'origen' => Incidencia::SOURCE_MANUAL,
            'reportado_por' => Usuario::factory(),
        ];
    }

    public function enRevision(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoIncidencia::EnRevision->value,
            'revisado_por' => Usuario::factory(),
            'revisado_en' => now(),
        ]);
    }

    public function resuelta(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => EstadoIncidencia::Resuelta->value,
            'notas_resolucion' => 'Reparación completada',
            'resuelto_por' => Usuario::factory(),
            'resuelto_en' => now(),
        ]);
    }

    public function desdeDevolucion(?DetalleDevolucion $detalle = null): static
    {
        return $this->state(fn (array $attributes) => [
            'origen' => Incidencia::SOURCE_RETURN,
            'detalle_devolucion_id' => $detalle?->id ?? DetalleDevolucion::factory()->danado(),
        ]);
    }
}
