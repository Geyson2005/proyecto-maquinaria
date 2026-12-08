<?php

namespace App\Http\Requests\Rentals;

use App\Enums\CondicionEquipo;
use App\Enums\ResultadoDevolucion;
use App\Models\Alquiler;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «registrar devolucion» antes de llegar al controlador.
class RegistrarDevolucionSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $destino = $this->route('alquiler');

        return $destino instanceof Alquiler && ($this->user()?->can('registrarDevolucion', $destino) ?? false);
    }

    public function rules(): array
    {
        return [
            'fecha_devolucion' => ['required', 'date_format:Y-m-d'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:20'],
            'detalles.*.equipo_id' => ['required', 'integer', 'distinct', 'exists:equipos,id'],
            'detalles.*.condicion' => ['required', Rule::enum(CondicionEquipo::class)],
            'detalles.*.resultado' => ['required', Rule::enum(ResultadoDevolucion::class)],
            'detalles.*.accesorios' => ['nullable', 'string', 'max:1000'],
            'detalles.*.elementos_faltantes' => ['nullable', 'string', 'max:1000'],
            'detalles.*.descripcion_dano' => ['nullable', 'string', 'max:2000'],
            'detalles.*.observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_devolucion.required' => 'Indique la fecha real de devolución.',
            'detalles.required' => 'Seleccione al menos un equipo devuelto.',
            'detalles.min' => 'Seleccione al menos un equipo devuelto.',
            'detalles.*.resultado.required' => 'Indique si el equipo queda en buen estado, requiere mantenimiento o está dañado.',
        ];
    }
}
