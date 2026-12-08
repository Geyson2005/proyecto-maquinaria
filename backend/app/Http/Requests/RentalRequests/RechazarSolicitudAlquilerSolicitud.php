<?php

namespace App\Http\Requests\RentalRequests;

use App\Models\SolicitudAlquiler;
use Illuminate\Foundation\Http\FormRequest;

// Valida los datos y permisos de la operación «rechazar solicitud alquiler» antes de llegar al controlador.
class RechazarSolicitudAlquilerSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $destino = $this->route('solicitud_alquiler');

        return $destino instanceof SolicitudAlquiler && ($this->user()?->can('rechazar', $destino) ?? false);
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['motivo.required' => 'Debe indicar el motivo del rechazo.'];
    }
}
