<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Se devuelve la disponibilidad de un equipo.

// Prepara los datos de la disponibilidad con el formato que recibe el frontend.
class DisponibilidadRecurso extends JsonResource
{
    public function toArray(Request $solicitud): array
    {
        return $this->resource;
    }
}
