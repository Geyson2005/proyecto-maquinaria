<?php

namespace Database\Factories;

use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

// Genera datos de ejemplo de archivo evidencia y permite ajustar sus estados.
class ArchivoEvidenciaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo_entidad' => 'entrega',
            'entidad_id' => 1,
            'clase' => 'foto',
            'ruta' => 'evidence/entrega/1/foto.jpg',
            'nombre_original' => 'foto.jpg',
            'mime' => 'image/jpeg',
            'tamano' => 2048,
            'subido_por' => Usuario::factory(),
        ];
    }

    public function paraIncidencia(Incidencia $incidencia): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_entidad' => 'incidencia',
            'entidad_id' => $incidencia->id,
            'ruta' => "evidence/incidencia/{$incidencia->id}/foto.jpg",
        ]);
    }
}
