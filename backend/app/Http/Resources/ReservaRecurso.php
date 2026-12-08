<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos de la reserva con el formato que recibe el frontend.
class ReservaRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'solicitud_alquiler_id' => $this->solicitud_alquiler_id,
            'solicitud_alquiler' => $this->whenLoaded('solicitudAlquiler', fn () => $this->solicitudAlquiler === null ? null : [
                'id' => $this->solicitudAlquiler->id,
                'codigo' => $this->solicitudAlquiler->codigo,
            ]),
            'cliente_id' => $this->cliente_id,
            'cliente' => $this->whenLoaded('cliente', fn () => [
                'id' => $this->cliente->id,
                'nombre' => $this->cliente->nombre,
                'tipo_documento' => $this->cliente->tipo_documento->value,
                'numero_documento' => $this->cliente->numero_documento,
            ]),
            'fecha_inicio' => $this->fecha_inicio?->toDateString(),
            'fecha_fin' => $this->fecha_fin?->toDateString(),
            'estado' => $this->estado->value,
            'etiqueta_estado' => $this->estado->etiqueta(),
            'vence_en' => $this->vence_en?->toIso8601String(),
            'cancelado_en' => $this->cancelado_en?->toIso8601String(),
            'cancelado_por' => $this->cancelado_por,
            'cancelador' => $this->whenLoaded('cancelador', fn () => $this->cancelador === null ? null : [
                'id' => $this->cancelador->id,
                'nombre' => $this->cancelador->nombre,
            ]),
            'motivo_cancelacion' => $this->motivo_cancelacion,
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($detalle) => [
                'id' => $detalle->id,
                'equipo_id' => $detalle->equipo_id,
                'equipos' => $detalle->equipos === null ? null : [
                    'id' => $detalle->equipos->id,
                    'codigo' => $detalle->equipos->codigo,
                    'nombre' => $detalle->equipos->nombre,
                ],
            ])->values()),
            'creado_por' => $this->creado_por,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
