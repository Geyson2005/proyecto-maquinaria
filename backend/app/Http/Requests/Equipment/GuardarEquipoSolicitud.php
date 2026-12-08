<?php

namespace App\Http\Requests\Equipment;

use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «guardar equipo» antes de llegar al controlador.
class GuardarEquipoSolicitud extends FormRequest
{
    private function destino(): ?Equipo
    {
        $destino = $this->route('equipos');

        return $destino instanceof Equipo ? $destino : null;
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
            : $actor->can('create', Equipo::class);
    }

    protected function prepareForValidation(): void
    {
        $limpiar = [];

        foreach (['codigo', 'nombre', 'marca', 'modelo', 'numero_serie', 'descripcion', 'ubicacion'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpiar[$campo] = trim($this->input($campo));
            }
        }

        if (isset($limpiar['codigo'])) {
            $limpiar['codigo'] = strtoupper($limpiar['codigo']);
        }

        if (($limpiar['numero_serie'] ?? null) === '') {
            $limpiar['numero_serie'] = null;
        }

        $this->merge($limpiar);
    }

    public function rules(): array
    {
        $destino = $this->destino();

        return [
            'codigo' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/',
                $this->unicoSinDistinguirMayusculas('codigo', 'Ya existe un equipo con ese código.', $destino),
            ],
            'nombre' => ['required', 'string', 'min:3', 'max:150'],
            'categoria_id' => [
                'required', 'integer', Rule::exists('categorias_equipos', 'id'),
                function (string $atributo, mixed $valor, Closure $rechazarValidacion) use ($destino): void {
                    if ($destino !== null && (int) $valor === $destino->categoria_id) {
                        return;
                    }

                    $categoria = CategoriaEquipo::query()->find($valor);

                    if ($categoria !== null && ! $categoria->esta_activo) {
                        $rechazarValidacion('La categoría seleccionada está desactivada.');
                    }
                },
            ],
            'marca' => ['required', 'string', 'max:100'],
            'modelo' => ['required', 'string', 'max:100'],
            'numero_serie' => [
                'nullable', 'string', 'max:100',
                $this->unicoSinDistinguirMayusculas('numero_serie', 'Ya existe un equipo con ese número de serie.', $destino),
            ],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'ubicacion' => ['required', 'string', 'max:150'],
            'tarifa_diaria' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    private function unicoSinDistinguirMayusculas(string $columna, string $mensaje, ?Equipo $destino): Closure
    {
        return function (string $atributo, mixed $valor, Closure $rechazarValidacion) use ($columna, $mensaje, $destino): void {
            if (! is_string($valor) || $valor === '') {
                return;
            }

            $existe = Equipo::query()
                ->whereRaw("lower({$columna}) = ?", [mb_strtolower($valor)])
                ->when($destino !== null, fn ($consulta) => $consulta->where('id', '!=', $destino->id))
                ->exists();

            if ($existe) {
                $rechazarValidacion($mensaje);
            }
        };
    }
}
