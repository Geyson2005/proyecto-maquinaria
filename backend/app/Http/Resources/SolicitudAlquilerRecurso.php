<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos de la solicitud de alquiler con el formato que recibe el frontend.
class SolicitudAlquilerRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'cliente_id' => $this->cliente_id,
            'cliente' => $this->whenLoaded('cliente', fn () => $this->cliente === null ? null : [
                'id' => $this->cliente->id,
                'nombre' => $this->cliente->nombre,
                'tipo_documento' => $this->cliente->tipo_documento->value,
                'numero_documento' => $this->cliente->numero_documento,
            ]),
            'prospecto' => $this->cliente_id === null ? [
                'nombre' => $this->prospecto_nombre,
                'documento' => $this->prospecto_documento,
                'telefono' => $this->prospecto_telefono,
                'email' => $this->prospecto_email,
            ] : null,
            'inicio_solicitado' => $this->inicio_solicitado?->toDateString(),
            'fin_solicitado' => $this->fin_solicitado?->toDateString(),
            'estado' => $this->estado->value,
            'etiqueta_estado' => $this->estado->etiqueta(),
            'origen' => $this->origen->value,
            'etiqueta_origen' => $this->origen->etiqueta(),
            'notas' => $this->notas,
            'motivo_decision' => $this->motivo_decision,
            'decidido_en' => $this->decidido_en?->toIso8601String(),
            'responsable_decision' => $this->whenLoaded('responsableDecision', fn () => $this->responsableDecision === null ? null : [
                'id' => $this->responsableDecision->id,
                'nombre' => $this->responsableDecision->nombre,
            ]),
            'creador' => $this->whenLoaded('creador', fn () => [
                'id' => $this->creador->id,
                'nombre' => $this->creador->nombre,
            ]),
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($detalle) => [
                'id' => $detalle->id,
                'equipo_id' => $detalle->equipo_id,
                'equipos' => $detalle->equipos === null ? null : [
                    'id' => $detalle->equipos->id,
                    'codigo' => $detalle->equipos->codigo,
                    'nombre' => $detalle->equipos->nombre,
                ],
                'categoria_id' => $detalle->categoria_id,
                'categoria' => $detalle->categoria === null ? null : [
                    'id' => $detalle->categoria->id,
                    'nombre' => $detalle->categoria->nombre,
                ],
                'cantidad' => $detalle->cantidad,
            ])->values()),
            'reservas' => $this->whenLoaded('reservas', fn () => $this->reservas->map(fn ($reserva) => [
                'id' => $reserva->id,
                'codigo' => $reserva->codigo,
                'estado' => $reserva->estado->value,
                'etiqueta_estado' => $reserva->estado->etiqueta(),
            ])->values()),
            'creado_por' => $this->creado_por,
            'actualizado_por' => $this->actualizado_por,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
