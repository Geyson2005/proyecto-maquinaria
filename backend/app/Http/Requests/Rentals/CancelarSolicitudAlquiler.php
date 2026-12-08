<?php

namespace App\Http\Requests\Rentals;

use App\Models\Alquiler;
use Illuminate\Foundation\Http\FormRequest;

// Comprueba el motivo enviado para cancelar un alquiler.
class CancelarSolicitudAlquiler extends FormRequest
{
    public function authorize(): bool
    {
        $destino = $this->route('alquiler');

        return $destino instanceof Alquiler && ($this->user()?->can('cancelar', $destino) ?? false);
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
