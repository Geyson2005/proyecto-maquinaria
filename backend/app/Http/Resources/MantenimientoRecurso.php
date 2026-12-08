<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MantenimientoRecurso extends JsonResource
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
            'incidencia_id' => $this->incidencia_id,
            'incidencia' => $this->whenLoaded('incidencia', fn () => $this->incidencia === null ? null : [
                'id' => $this->incidencia->id,
                'codigo' => $this->incidencia->codigo,
            ]),
            'tipo' => $this->tipo->value,
            'etiqueta_tipo' => $this->tipo->etiqueta(),
            'estado' => $this->estado->value,
            'etiqueta_estado' => $this->estado->etiqueta(),
            'fecha_inicio' => $this->fecha_inicio?->toDateString(),
            'fecha_fin' => $this->fecha_fin?->toDateString(),
            'descripcion' => $this->descripcion,
            'notas' => $this->notas,
            'tecnico' => $this->whenLoaded('tecnico', fn () => $this->tecnico === null ? null : [
                'id' => $this->tecnico->id,
                'nombre' => $this->tecnico->nombre,
            ]),
            'iniciado_en' => $this->iniciado_en?->toIso8601String(),
            'completado_en' => $this->completado_en?->toIso8601String(),
            'notas_cierre' => $this->notas_cierre,
            'fecha_proximo_mantenimiento' => $this->fecha_proximo_mantenimiento?->toDateString(),
            'cancelado_en' => $this->cancelado_en?->toIso8601String(),
            'motivo_cancelacion' => $this->motivo_cancelacion,
            'equipo_liberado' => $this->when(
                array_key_exists('equipo_liberado', $this->resource->getAttributes()),
                fn () => $this->resource->getAttribute('equipo_liberado'),
            ),
            'incidencias_bloqueantes' => $this->when(
                array_key_exists('incidencias_bloqueantes', $this->resource->getAttributes()),
                fn () => $this->resource->getAttribute('incidencias_bloqueantes'),
            ),
            'creado_por' => $this->creado_por,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}