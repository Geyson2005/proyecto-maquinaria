<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos de la incidencia con el formato que recibe el frontend.
class IncidenciaRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'equipo_id' => $this->equipo_id,
            'equipos' => $this->whenLoaded('equipos', fn () => [
                'id' => $this->equipos->id,
                'codigo' => $this->equipos->codigo,
                'nombre' => $this->equipos->nombre,
            ]),
            'alquiler_id' => $this->alquiler_id,
            'alquiler' => $this->whenLoaded('alquiler', fn () => $this->alquiler === null ? null : [
                'id' => $this->alquiler->id,
                'codigo' => $this->alquiler->codigo,
            ]),
            'detalle_devolucion_id' => $this->detalle_devolucion_id,
            'tipo' => $this->tipo->value,
            'etiqueta_tipo' => $this->tipo->etiqueta(),
            'gravedad' => $this->gravedad->value,
            'etiqueta_gravedad' => $this->gravedad->etiqueta(),
            'descripcion' => $this->descripcion,
            'estado' => $this->estado->value,
            'etiqueta_estado' => $this->estado->etiqueta(),
            'bloquea_disponibilidad' => $this->estado->bloqueaDisponibilidad(),
            'origen' => $this->origen,
            'reportador' => $this->whenLoaded('reportador', fn () => [
                'id' => $this->reportador->id,
                'nombre' => $this->reportador->nombre,
            ]),
            'revisor' => $this->whenLoaded('revisor', fn () => $this->revisor === null ? null : [
                'id' => $this->revisor->id,
                'nombre' => $this->revisor->nombre,
            ]),
            'revisado_en' => $this->revisado_en?->toIso8601String(),
            'notas_resolucion' => $this->notas_resolucion,
            'responsable_resolucion' => $this->whenLoaded('responsableResolucion', fn () => $this->responsableResolucion === null ? null : [
                'id' => $this->responsableResolucion->id,
                'nombre' => $this->responsableResolucion->nombre,
            ]),
            'resuelto_en' => $this->resuelto_en?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
