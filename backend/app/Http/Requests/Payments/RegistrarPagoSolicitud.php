<?php

namespace App\Http\Requests\Payments;

use App\Enums\MetodoPago;
use App\Models\Pago;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarPagoSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pago::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'monto' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'metodo' => ['required', Rule::enum(MetodoPago::class)],
            'fecha_pago' => ['required', 'date_format:Y-m-d'],
            'referencia' => [
                'nullable',
                Rule::requiredIf(fn () => in_array($this->input('metodo'), ['transferencia', 'deposito'], true)),
                'string',
                'max:100',
            ],
            'notas' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'monto.required' => 'Indique el importe.',
            'monto.gt' => 'El importe debe ser mayor que cero.',
            'metodo.required' => 'Seleccione el medio de pago.',
            'fecha_pago.required' => 'Indique la fecha del pago.',
            'referencia.required' => 'La referencia es obligatoria para transferencias y depósitos.',
        ];
    }
}