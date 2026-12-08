<?php

namespace App\Http\Requests\Dashboard;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;

class PanelSolicitud extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres, RolUsuario::TecnicoMantenimiento) ?? false;
    }

    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }
}