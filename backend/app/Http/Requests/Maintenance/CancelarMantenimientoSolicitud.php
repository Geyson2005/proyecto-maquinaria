<?php

namespace App\Http\Requests\Maintenance;

use App\Models\Mantenimiento;
use Illuminate\Foundation\Http\FormRequest;

class CancelarMantenimientoSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $objetivo = $this->route('mantenimiento');

        return $objetivo instanceof Mantenimiento && ($this->user()?->can('cancelar', $objetivo) ?? false);
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['motivo.required' => 'Debe indicar el motivo de la cancelación.'];
    }
}