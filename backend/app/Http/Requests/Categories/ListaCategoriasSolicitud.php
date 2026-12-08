<?php

namespace App\Http\Requests\Categories;

use App\Http\Requests\ListaSolicitud;
use App\Models\CategoriaEquipo;

// Valida los datos y permisos de la operación «lista categorias» antes de llegar al controlador.
class ListaCategoriasSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', CategoriaEquipo::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'esta_activo' => ['nullable', 'boolean'],
        ]);
    }
}
