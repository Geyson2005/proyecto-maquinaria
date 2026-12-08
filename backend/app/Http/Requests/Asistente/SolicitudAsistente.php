<?php

namespace App\Http\Requests\Asistente;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;

class SolicitudAsistente extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tieneRol(RolUsuario::Asistente) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
