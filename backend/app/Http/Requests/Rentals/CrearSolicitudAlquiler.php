<?php

namespace App\Http\Requests\Rentals;

use App\Models\Alquiler;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos necesarios para crear un alquiler directo o convertir una reserva.
class CrearSolicitudAlquiler extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Alquiler::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'reserva_id' => ['nullable', 'integer', Rule::exists('reservas', 'id')],
            'cliente_id' => ['required_without:reserva_id', 'nullable', 'integer', Rule::exists('clientes', 'id')],
            'fecha_inicio' => ['required_without:reserva_id', 'nullable', 'date_format:Y-m-d'],
            'fecha_devolucion_prevista' => ['required_without:reserva_id', 'nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'ids_equipos' => ['required_without:reserva_id', 'nullable', 'array', 'max:20'],
            'ids_equipos.*' => ['integer', 'distinct', 'exists:equipos,id'],
            'monto_total' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_inicio.required_without' => 'Indique la fecha de inicio.',
            'fecha_devolucion_prevista.required_without' => 'Indique la fecha prevista de devolución.',
            'fecha_devolucion_prevista.after_or_equal' => 'La fecha prevista de devolución no puede ser anterior al inicio.',
            'monto_total.min' => 'El monto total no puede ser negativo.',
        ];
    }
}
