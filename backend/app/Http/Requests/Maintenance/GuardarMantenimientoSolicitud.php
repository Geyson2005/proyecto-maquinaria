<?php

namespace App\Http\Requests\Maintenance;

use App\Enums\TipoMantenimiento;
use App\Models\Mantenimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarMantenimientoSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Mantenimiento::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['descripcion', 'notas'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => trim($this->input($campo))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'equipo_id' => ['required', 'integer', Rule::exists('equipos', 'id')],
            'tipo' => ['required', Rule::enum(TipoMantenimiento::class)],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'descripcion' => ['required', 'string', 'min:3', 'max:2000'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'tecnico_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'incidencia_id' => ['nullable', 'integer', Rule::exists('incidencias', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'equipo_id.required' => 'Seleccione el equipo.',
            'tipo.required' => 'Indique el tipo de mantenimiento.',
            'fecha_inicio.required' => 'Indique la fecha de inicio.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
            'descripcion.required' => 'Describa el trabajo a realizar.',
            'tecnico_id.required' => 'Seleccione el responsable.',
        ];
    }
}