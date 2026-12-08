<?php

namespace App\Http\Requests\Incidents;

use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Models\Incidencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «reportar incidencia» antes de llegar al controlador.
class ReportarIncidenciaSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Incidencia::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('descripcion'))) {
            $this->merge(['descripcion' => trim($this->input('descripcion'))]);
        }
    }

    public function rules(): array
    {
        return [
            'equipo_id' => ['required', 'integer', Rule::exists('equipos', 'id')],
            'tipo' => ['required', Rule::enum(TipoIncidencia::class)],
            'gravedad' => ['required', Rule::enum(GravedadIncidencia::class)],
            'descripcion' => ['required', 'string', 'min:3', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'equipo_id.required' => 'Seleccione el equipo.',
            'tipo.required' => 'Indique el tipo de incidencia.',
            'gravedad.required' => 'Indique la severidad.',
            'descripcion.required' => 'Describa la incidencia.',
        ];
    }
}
