<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos del registro de auditoría con el formato que recibe el frontend.
class RegistroAuditoriaRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario === null
                ? null
                : ['id' => $this->usuario->id, 'nombre' => $this->usuario->nombre]),
            'accion' => $this->accion,
            'tipo_entidad' => $this->tipo_entidad,
            'entidad_id' => $this->entidad_id,
            'valores_anteriores' => $this->valores_anteriores,
            'valores_nuevos' => $this->valores_nuevos,
            'ip' => $this->ip,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
