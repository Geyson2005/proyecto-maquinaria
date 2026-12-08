<?php

namespace App\Http\Requests\Reservations;

use App\Enums\EstadoReserva;
use App\Http\Requests\ListaSolicitud;
use App\Models\Reserva;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «lista reservas» antes de llegar al controlador.
class ListaReservasSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Reserva::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'estado' => ['nullable', Rule::enum(EstadoReserva::class)],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'solicitud_alquiler_id' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
    }
}
