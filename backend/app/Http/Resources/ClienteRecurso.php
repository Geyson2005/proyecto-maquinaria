<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos del cliente con el formato que recibe el frontend.
class ClienteRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'tipo_documento' => $this->tipo_documento->value,
            'etiqueta_tipo_documento' => $this->tipo_documento->etiqueta(),
            'numero_documento' => $this->numero_documento,
            'nombre' => $this->nombre,
            'nombre_contacto' => $this->nombre_contacto,
            'telefono' => $this->telefono,
            'email' => $this->email,
            'direccion' => $this->direccion,
            'notas' => $this->notas,
            'esta_activo' => $this->esta_activo,
            'creado_por' => $this->creado_por,
            'actualizado_por' => $this->actualizado_por,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
