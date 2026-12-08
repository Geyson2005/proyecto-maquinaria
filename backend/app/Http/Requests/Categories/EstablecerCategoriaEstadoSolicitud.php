<?php

namespace App\Http\Requests\Categories;

use App\Models\CategoriaEquipo;
use Illuminate\Foundation\Http\FormRequest;

// Valida los datos y permisos de la operación «establecer categoria estado» antes de llegar al controlador.
class EstablecerCategoriaEstadoSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        $categoria = $this->route('categoria');

        return $categoria instanceof CategoriaEquipo
            && ($this->user()?->can('cambiarEstado', $categoria) ?? false);
    }

    public function rules(): array
    {
        return [
            'esta_activo' => ['required', 'boolean'],
        ];
    }
}
