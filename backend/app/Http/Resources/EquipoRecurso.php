<?php

namespace App\Http\Resources;

use App\Enums\EstadoEquipo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos del equipo con el formato que recibe el frontend.
class EquipoRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        // se debe devolver el estado efectivo, si no existe se devuelve el estado actual
        $efectivo = $this->resource->getAttribute('estado_efectivo') ?? $this->estado->value;

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'categoria_id' => $this->categoria_id,
            'categoria' => $this->whenLoaded('categoria', fn () => [
                'id' => $this->categoria->id,
                'nombre' => $this->categoria->nombre,
                'esta_activo' => $this->categoria->esta_activo,
            ]),
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'numero_serie' => $this->numero_serie,
            'descripcion' => $this->descripcion,
            'ubicacion' => $this->ubicacion,
            'estado' => $this->estado->value,
            'etiqueta_estado' => $this->estado->etiqueta(),
            'estado_efectivo' => $efectivo,
            'etiqueta_estado_efectivo' => $efectivo === 'reservado'
                ? 'Reservado'
                : EstadoEquipo::from($efectivo)->etiqueta(),
            'tarifa_diaria' => $this->tarifa_diaria,
            'creado_por' => $this->creado_por,
            'actualizado_por' => $this->actualizado_por,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
