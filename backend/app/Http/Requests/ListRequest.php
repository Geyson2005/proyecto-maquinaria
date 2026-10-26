<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class ListRequest extends FormRequest
{
    
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', 15);
    }

    /**
     * Término de búsqueda listo para ILIKE, con los comodines escapados.
     */
    public function searchTerm(): ?string
    {
        $term = trim((string) $this->input('search', ''));

        return $term === '' ? null : '%'.addcslashes($term, '%_\\').'%';
    }
}