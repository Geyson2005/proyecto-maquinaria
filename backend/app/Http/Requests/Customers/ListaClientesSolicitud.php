<?php

namespace App\Http\Requests\Customers;

use App\Enums\TipoDocumento;
use App\Http\Requests\ListaSolicitud;
use App\Models\Cliente;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «lista clientes» antes de llegar al controlador.
class ListaClientesSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Cliente::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'esta_activo' => ['nullable', 'boolean'],
            'tipo_documento' => ['nullable', Rule::enum(TipoDocumento::class)],
        ]);
    }
}
