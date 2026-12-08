<?php

namespace App\Http\Requests\Equipment;

use App\Enums\EstadoEquipo;
use App\Http\Requests\ListaSolicitud;
use App\Models\Equipo;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «lista equipo» antes de llegar al controlador.
class ListaEquipoSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Equipo::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'categoria_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', Rule::in(EstadoEquipo::valores())],
        ]);
    }
}
