<?php

namespace App\Http\Requests\Reservations;

use App\Models\Reserva;
use Illuminate\Foundation\Http\FormRequest;

// Valida los datos y permisos de la operación «cancelar reserva» antes de llegar al controlador.
class CancelarReservaSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $destino = $this->route('reserva');

        return $destino instanceof Reserva && ($this->user()?->can('cancelar', $destino) ?? false);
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
