<?php

namespace App\Http\Requests\Reservations;

use App\Http\Requests\ListaSolicitud;
use App\Models\Reserva;

// Valida los datos y permisos de la operación «lista cancelaciones» antes de llegar al controlador.
class ListaCancelacionesSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('verCancelaciones', Reserva::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
    }
}
