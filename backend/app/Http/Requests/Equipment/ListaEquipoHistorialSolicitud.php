<?php

namespace App\Http\Requests\Equipment;

use App\Enums\TipoEventoHistorial;
use App\Http\Requests\ListaSolicitud;
use App\Models\Equipo;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «lista equipo historial» antes de llegar al controlador.
class ListaEquipoHistorialSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        $equipos = $this->route('equipos');

        return $equipos instanceof Equipo
            && ($this->user()?->can('verHistorial', $equipos) ?? false);
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'tipo' => ['nullable', Rule::in(TipoEventoHistorial::valores())],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
    }
}
