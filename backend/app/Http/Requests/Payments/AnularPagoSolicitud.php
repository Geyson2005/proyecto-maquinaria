<?php

namespace App\Http\Requests\Payments;

use App\Models\Pago;
use Illuminate\Foundation\Http\FormRequest;

class AnularPagoSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $objetivo = $this->route('pago');

        return $objetivo instanceof Pago && ($this->user()?->can('anular', $objetivo) ?? false);
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['motivo.required' => 'Debe indicar el motivo de la anulación.'];
    }
}