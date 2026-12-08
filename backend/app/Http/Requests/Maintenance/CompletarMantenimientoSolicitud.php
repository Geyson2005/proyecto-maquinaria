<?php

namespace App\Http\Requests\Maintenance;

use App\Models\Mantenimiento;
use Illuminate\Foundation\Http\FormRequest;

class CompletarMantenimientoSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $objetivo = $this->route('mantenimiento');

        return $objetivo instanceof Mantenimiento && ($this->user()?->can('completar', $objetivo) ?? false);
    }

    public function rules(): array
    {
        return [
            'notas_cierre' => ['nullable', 'string', 'max:2000'],
            'fecha_proximo_mantenimiento' => ['nullable', 'date_format:Y-m-d'],
            'resolver_incidencia' => ['nullable', 'boolean'],
        ];
    }
}