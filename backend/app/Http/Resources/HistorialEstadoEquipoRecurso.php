<?php

namespace App\Http\Resources;

use App\Enums\TipoEventoHistorial;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Se devuelve un historial de cambios de estado de un equipo.

// Prepara los datos del historial del equipo con el formato que recibe el frontend.
class HistorialEstadoEquipoRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        $titulo = $this->estado_anterior === null
            ? "Estado inicial: {$this->estado_nuevo->etiqueta()}"
            : "Cambio de estado: {$this->estado_anterior->etiqueta()} → {$this->estado_nuevo->etiqueta()}";

        return [
            'id' => $this->id,
            'tipo' => TipoEventoHistorial::CambioEstado->value,
            'ocurrido_en' => $this->created_at?->toIso8601String(),
            'titulo' => $titulo,
            'detalle' => $this->motivo,
            'actor' => $this->whenLoaded('responsableCambio', fn () => [
                'id' => $this->responsableCambio->id,
                'nombre' => $this->responsableCambio->nombre,
            ]),
            'estado_anterior' => $this->estado_anterior?->value,
            'estado_nuevo' => $this->estado_nuevo->value,
        ];
    }
}
