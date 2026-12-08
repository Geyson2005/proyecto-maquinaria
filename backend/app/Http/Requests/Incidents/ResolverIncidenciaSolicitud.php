<?php

namespace App\Http\Requests\Incidents;

use App\Models\Incidencia;
use Illuminate\Foundation\Http\FormRequest;

// Valida los datos y permisos de la operación «resolver incidencia» antes de llegar al controlador.
class ResolverIncidenciaSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $destino = $this->route('incidencia');

        return $destino instanceof Incidencia && ($this->user()?->can('resolver', $destino) ?? false);
    }

    public function rules(): array
    {
        return [
            'notas_resolucion' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return ['notas_resolucion.required' => 'Indique las notas de la resolución.'];
    }
}
