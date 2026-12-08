<?php

namespace App\Http\Requests\RentalRequests;

use App\Models\SolicitudAlquiler;
use Illuminate\Foundation\Http\FormRequest;

// Valida los datos y permisos de la operación «cancelar solicitud alquiler» antes de llegar al controlador.
class CancelarSolicitudAlquilerSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $destino = $this->route('solicitud_alquiler');

        return $destino instanceof SolicitudAlquiler && ($this->user()?->can('cancelar', $destino) ?? false);
    }

    public function rules(): array
    {
        return [
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }
}
