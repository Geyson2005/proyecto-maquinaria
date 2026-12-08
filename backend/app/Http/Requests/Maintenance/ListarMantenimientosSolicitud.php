<?php

namespace App\Http\Requests\Maintenance;

use App\Enums\EstadoMantenimiento;
use App\Enums\TipoMantenimiento;
use App\Http\Requests\ListaSolicitud;
use App\Models\Mantenimiento;
use Illuminate\Validation\Rule;

class ListarMantenimientosSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Mantenimiento::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'tipo' => ['nullable', Rule::enum(TipoMantenimiento::class)],
            'estado' => ['nullable', Rule::enum(EstadoMantenimiento::class)],
            'equipo_id' => ['nullable', 'integer', 'min:1'],
            'tecnico_id' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
    }
}