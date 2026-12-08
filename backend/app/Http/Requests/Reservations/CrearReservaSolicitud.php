<?php

namespace App\Http\Requests\Reservations;

use App\Models\Reserva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «crear reserva» antes de llegar al controlador.
class CrearReservaSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Reserva::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'solicitud_alquiler_id' => ['nullable', 'integer', Rule::exists('solicitudes_alquiler', 'id')],
            'cliente_id' => ['required_without:solicitud_alquiler_id', 'nullable', 'integer', Rule::exists('clientes', 'id')],
            'fecha_inicio' => ['required_without:solicitud_alquiler_id', 'nullable', 'date_format:Y-m-d'],
            'fecha_fin' => ['required_without:solicitud_alquiler_id', 'nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'ids_equipos' => ['required_without:solicitud_alquiler_id', 'nullable', 'array', 'max:20'],
            'ids_equipos.*' => ['integer', 'distinct', 'exists:equipos,id'],
            'vence_en' => ['nullable', 'date', 'after:now'],
        ];
    }
}
