<?php

namespace App\Http\Requests\Equipment;

use App\Models\Equipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «cambiar estado equipo» antes de llegar al controlador.
class CambiarEstadoEquipoSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $equipos = $this->route('equipos');

        return $equipos instanceof Equipo
            && ($this->user()?->can('cambiarEstado', $equipos) ?? false);
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(['disponible', 'mantenimiento', 'inactivo'])],
            'motivo' => [
                'nullable', 'string', 'max:500',
                Rule::requiredIf(fn () => in_array($this->input('estado'), ['mantenimiento', 'inactivo'], true)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Debe indicar el motivo del cambio de estado.',
            'estado.in' => 'El estado solicitado no se puede establecer manualmente.',
        ];
    }
}
