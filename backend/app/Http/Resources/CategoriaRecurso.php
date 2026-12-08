<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos de la categoría con el formato que recibe el frontend.
class CategoriaRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'esta_activo' => $this->esta_activo,
            // El listado trae el conteo con withCount; en el resto de respuestas se consulta una vez.
            'cantidad_equipos' => $this->equipos_count ?? $this->equipos()->count(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
