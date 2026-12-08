<?php

namespace App\Http\Requests\Payments;

use App\Enums\MetodoPago;
use App\Enums\EstadoPago;
use App\Http\Requests\ListaSolicitud;
use App\Models\Pago;
use Illuminate\Validation\Rule;

class ListarPagosSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Pago::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'alquiler_id' => ['nullable', 'integer', 'min:1'],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'metodo' => ['nullable', Rule::enum(MetodoPago::class)],
            'estado' => ['nullable', Rule::enum(EstadoPago::class)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);
    }
}