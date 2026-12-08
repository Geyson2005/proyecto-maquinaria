<?php

namespace App\Http\Requests\Users;

use App\Enums\RolUsuario;
use App\Http\Requests\ListaSolicitud;
use App\Models\Usuario;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «lista usuarios» antes de llegar al controlador.
class ListaUsuariosSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Usuario::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'rol' => ['nullable', Rule::in(array_column(RolUsuario::cases(), 'value'))],
            'esta_activo' => ['nullable', 'boolean'],
        ]);
    }
}
