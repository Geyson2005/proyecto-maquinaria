<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos del usuario con el formato que recibe el frontend.
class UsuarioRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'rol' => $this->rol?->value,
            'etiqueta_rol' => $this->rol?->etiqueta(),
            'esta_activo' => $this->esta_activo,
            'ultimo_acceso_en' => $this->ultimo_acceso_en?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
