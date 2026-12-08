<?php

namespace App\Http\Requests\Rentals;

use App\Enums\CondicionEquipo;
use App\Models\Alquiler;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «registrar entrega» antes de llegar al controlador.
class RegistrarEntregaSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $destino = $this->route('alquiler');

        return $destino instanceof Alquiler && ($this->user()?->can('entregar', $destino) ?? false);
    }

    public function rules(): array
    {
        return [
            'fecha_entrega' => ['required', 'date_format:Y-m-d'],
            'nombre_receptor' => ['nullable', 'string', 'max:150'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:20'],
            'detalles.*.equipo_id' => ['required', 'integer', 'distinct', 'exists:equipos,id'],
            'detalles.*.condicion' => ['required', Rule::enum(CondicionEquipo::class)],
            'detalles.*.accesorios' => ['nullable', 'string', 'max:1000'],
            'detalles.*.observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_entrega.required' => 'Indique la fecha de entrega.',
            'detalles.required' => 'Seleccione al menos un equipo para entregar.',
            'detalles.min' => 'Seleccione al menos un equipo para entregar.',
            'detalles.*.condicion.required' => 'Indique la condición del equipo.',
        ];
    }
}
