<?php

namespace App\Http\Requests\Users;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

// Valida los datos y permisos de la operación «guardar usuario» antes de llegar al controlador.
class GuardarUsuarioSolicitud extends FormRequest
{
    private function destino(): ?Usuario
    {
        $destino = $this->route('usuario');

        return $destino instanceof Usuario ? $destino : null;
    }

    public function authorize(): bool
    {
        $actor = $this->user();
        $destino = $this->destino();

        if ($actor === null) {
            return false;
        }

        return $destino !== null
            ? $actor->can('update', $destino)
            : $actor->can('create', Usuario::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => is_string($this->input('nombre')) ? trim($this->input('nombre')) : $this->input('nombre'),
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    public function rules(): array
    {
        $destino = $this->destino();

        $reglas = [
            'nombre' => ['required', 'string', 'min:3', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($destino?->id),
            ],
            'rol' => ['required', Rule::in(RolUsuario::valoresInternos())],
        ];

        if ($destino === null) {
            $reglas['password'] = ['required', 'string', Password::min(8)->letters()->numbers()];
        }

        return $reglas;
    }
}
