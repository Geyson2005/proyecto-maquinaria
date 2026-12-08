<?php

namespace App\Http\Requests\Availability;

use App\Models\Equipo;

// Comprueba las fechas de la consulta de disponibilidad de un equipo.
class EquipoDisponibilidadSolicitud extends ConsultaDisponibilidadSolicitud
{
    public function authorize(): bool
    {
        $equipos = $this->route('equipos');

        return $equipos instanceof Equipo
            && ($this->user()?->can('verDisponibilidad', $equipos) ?? false);
    }

    public function rules(): array
    {
        return $this->reglasRango();
    }
}
