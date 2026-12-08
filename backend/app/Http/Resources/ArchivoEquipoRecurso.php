<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Prepara los datos del archivo del equipo con el formato que recibe el frontend.
class ArchivoEquipoRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return [
            'id' => $this->id,
            'equipo_id' => $this->equipo_id,
            'clase' => $this->clase,
            'nombre_original' => $this->nombre_original,
            'mime' => $this->mime,
            'tamano' => $this->tamano,
            'subido_por' => $this->subido_por,
            'created_at' => $this->created_at?->toIso8601String(),
            'url_descarga' => route('v1.equipos.archivos.download', [
                'equipos' => $this->equipo_id,
                'archivo' => $this->id,
            ]),
        ];
    }
}
