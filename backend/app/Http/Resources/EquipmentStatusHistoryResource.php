<?php

namespace App\Http\Resources;

use App\Enums\HistoryEventType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Se devuelve un historial de cambios de estado de un equipo.

class EquipmentStatusHistoryResource extends JsonResource
{
    
    public function toArray(Request $request): array
    {
        $title = $this->from_status === null
            ? "Estado inicial: {$this->to_status->label()}"
            : "Cambio de estado: {$this->from_status->label()} → {$this->to_status->label()}";

        return [
            'id' => $this->id,
            'type' => HistoryEventType::StatusChange->value,
            'occurred_at' => $this->created_at?->toIso8601String(),
            'title' => $title,
            'detail' => $this->reason,
            'actor' => $this->whenLoaded('changer', fn () => [
                'id' => $this->changer->id,
                'name' => $this->changer->name,
            ]),
            'from_status' => $this->from_status?->value,
            'to_status' => $this->to_status->value,
        ];
    }
}