<?php

namespace App\Http\Requests\Incidents;

use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Http\Requests\ListaSolicitud;
use App\Models\Incidencia;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «lista incidencias» antes de llegar al controlador.
class ListaIncidenciasSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Incidencia::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'estado' => ['nullable', Rule::enum(EstadoIncidencia::class)],
            'tipo' => ['nullable', Rule::enum(TipoIncidencia::class)],
            'gravedad' => ['nullable', Rule::enum(GravedadIncidencia::class)],
            'equipo_id' => ['nullable', 'integer', 'min:1'],
            'alquiler_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
