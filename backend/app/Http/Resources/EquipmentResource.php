<?php

namespace App\Http\Resources;

use App\Enums\EquipmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class EquipmentResource extends JsonResource
{
    

    public function toArray(Request $request): array
    {
        // se debe devolver el estado efectivo, si no existe se devuelve el estado actual
        $effective = $this->resource->getAttribute('effective_status') ?? $this->status->value;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'is_active' => $this->category->is_active,
            ]),
            'brand' => $this->brand,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'description' => $this->description,
            'location' => $this->location,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'effective_status' => $effective,
            'effective_status_label' => $effective === 'reserved'
                ? 'Reservado'
                : EquipmentStatus::from($effective)->label(),
            'daily_rate' => $this->daily_rate,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}