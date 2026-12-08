<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Comparte la validación de paginación y búsqueda y acepta los nombres anteriores de los filtros.
abstract class ListaSolicitud extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['search' => 'busqueda', 'from' => 'desde', 'to' => 'hasta', 'user_id' => 'usuario_id'] as $anterior => $actual) {
            if (! $this->exists($actual) && $this->exists($anterior)) {
                $this->merge([$actual => $this->input($anterior)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'busqueda' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function porPagina(): int
    {
        return $this->integer('per_page', 15);
    }

    public function terminoBusqueda(): ?string
    {
        $termino = trim((string) $this->input('busqueda', ''));

        return $termino === '' ? null : '%'.addcslashes($termino, '%_\\').'%';
    }
}
