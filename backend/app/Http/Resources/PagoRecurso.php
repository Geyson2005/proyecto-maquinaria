<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PagoRecurso extends JsonResource
{
    
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'alquiler_id' => $this->alquiler_id,
            'alquiler' => $this->whenLoaded('alquiler', fn () => [
                'id' => $this->alquiler->id,
                'codigo' => $this->alquiler->codigo,
                'monto_total' => $this->alquiler->monto_total,
                'cliente' => $this->alquiler->relationLoaded('cliente') && $this->alquiler->cliente !== null
                    ? ['id' => $this->alquiler->cliente->id, 'nombre' => $this->alquiler->cliente->nombre]
                    : null,
            ]),
            'monto' => $this->monto,
            'metodo' => $this->metodo->value,
            'etiqueta_metodo' => $this->metodo->etiqueta(),
            'fecha_pago' => $this->fecha_pago?->toDateString(),
            'referencia' => $this->referencia,
            'notas' => $this->notas,
            'estado' => $this->estado->value,
            'etiqueta_estado' => $this->estado->etiqueta(),
            'anulado_en' => $this->anulado_en?->toIso8601String(),
            'motivo_anulacion' => $this->motivo_anulacion,
            'anulador' => $this->whenLoaded('anulador', fn () => $this->anulador === null ? null : [
                'id' => $this->anulador->id,
                'nombre' => $this->anulador->nombre,
            ]),
            'creador' => $this->whenLoaded('creador', fn () => [
                'id' => $this->creador->id,
                'nombre' => $this->creador->nombre,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}