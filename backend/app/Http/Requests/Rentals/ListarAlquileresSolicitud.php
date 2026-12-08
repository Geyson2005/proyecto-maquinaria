<?php

namespace App\Http\Requests\Rentals;

use App\Enums\EstadoSeguimiento;
use App\Http\Requests\ListaSolicitud;
use App\Models\Alquiler;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «listar alquileres» antes de llegar al controlador.
class ListarAlquileresSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Alquiler::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'estado_seguimiento' => ['nullable', Rule::in(array_column(EstadoSeguimiento::cases(), 'value'))],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
    }
}
