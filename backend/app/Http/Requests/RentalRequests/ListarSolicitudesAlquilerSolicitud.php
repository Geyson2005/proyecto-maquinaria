<?php

namespace App\Http\Requests\RentalRequests;

use App\Enums\EstadoSolicitud;
use App\Enums\OrigenSolicitud;
use App\Http\Requests\ListaSolicitud;
use App\Models\SolicitudAlquiler;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «listar solicitudes alquiler» antes de llegar al controlador.
class ListarSolicitudesAlquilerSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', SolicitudAlquiler::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'estado' => ['nullable', Rule::enum(EstadoSolicitud::class)],
            'origen' => ['nullable', Rule::enum(OrigenSolicitud::class)],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
    }
}
