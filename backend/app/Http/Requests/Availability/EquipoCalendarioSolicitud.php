<?php

namespace App\Http\Requests\Availability;

use App\Models\Equipo;
use Illuminate\Foundation\Http\FormRequest;

// Comprueba el mes que se usará para mostrar el calendario del equipo.
class EquipoCalendarioSolicitud extends FormRequest
{
    // se verifica que el usuario puede ver la disponibilidad de ese equipo
    public function authorize(): bool
    {
        $equipos = $this->route('equipos');

        return $equipos instanceof Equipo
            && ($this->user()?->can('verDisponibilidad', $equipos) ?? false);
    }

    // se verifica que el mes es válido
    public function rules(): array
    {
        return [
            'mes' => ['required', 'date_format:Y-m'],
        ];
    }

    public function messages(): array
    {
        return [
            'mes.required' => 'Indique el mes que desea consultar.',
            'mes.date_format' => 'El mes debe tener el formato AAAA-MM.',
        ];
    }
}
