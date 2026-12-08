<?php

namespace App\Http\Requests\Categories;

use App\Models\CategoriaEquipo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

// Valida los datos y permisos de la operación «guardar categoria» antes de llegar al controlador.
class GuardarCategoriaSolicitud extends FormRequest
{
    private function destino(): ?CategoriaEquipo
    {
        $destino = $this->route('categoria');

        return $destino instanceof CategoriaEquipo ? $destino : null;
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
            : $actor->can('create', CategoriaEquipo::class);
    }

    protected function prepareForValidation(): void
    {
        $limpiar = [];

        foreach (['nombre', 'descripcion'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpiar[$campo] = trim($this->input($campo));
            }
        }

        $this->merge($limpiar);
    }

    public function rules(): array
    {
        $destino = $this->destino();

        return [
            'nombre' => [
                'required', 'string', 'min:3', 'max:100',
                function (string $atributo, mixed $valor, Closure $rechazarValidacion) use ($destino): void {
                    $existe = CategoriaEquipo::query()
                        ->whereRaw('lower(nombre) = ?', [mb_strtolower(trim((string) $valor))])
                        ->when($destino !== null, fn ($consulta) => $consulta->where('id', '!=', $destino->id))
                        ->exists();

                    if ($existe) {
                        $rechazarValidacion('Ya existe una categoría con ese nombre.');
                    }
                },
            ],
            'descripcion' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
