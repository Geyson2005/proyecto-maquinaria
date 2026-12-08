<?php

namespace App\Http\Requests\RentalRequests;

use App\Models\SolicitudAlquiler;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «guardar solicitud alquiler» antes de llegar al controlador.
class GuardarSolicitudAlquilerSolicitud extends FormRequest
{
    private function destino(): ?SolicitudAlquiler
    {
        $destino = $this->route('solicitud_alquiler');

        return $destino instanceof SolicitudAlquiler ? $destino : null;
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
            : $actor->can('create', SolicitudAlquiler::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('notas'))) {
            $this->merge(['notas' => trim($this->input('notas'))]);
        }
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')],
            'inicio_solicitado' => ['required', 'date_format:Y-m-d'],
            'fin_solicitado' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio_solicitado'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:20'],
            'detalles.*.equipo_id' => ['nullable', 'integer', 'exists:equipos,id'],
            'detalles.*.categoria_id' => ['nullable', 'integer', 'exists:categorias_equipos,id'],
            'detalles.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function withValidator(Validator $validador): void
    {
        $validador->after(function (Validator $validador): void {
            $equiposVistos = [];
            $categoriasVistas = [];

            foreach ((array) $this->input('detalles', []) as $indice => $detalle) {
                if (! is_array($detalle)) {
                    continue;
                }

                $equipoId = ! empty($detalle['equipo_id']) ? (int) $detalle['equipo_id'] : null;
                $categoriaId = ! empty($detalle['categoria_id']) ? (int) $detalle['categoria_id'] : null;

                if (($equipoId === null) === ($categoriaId === null)) {
                    $validador->errors()->add("detalles.{$indice}.equipo_id", 'Indique un equipo o una categoría (no ambos ni ninguno).');

                    continue;
                }

                if ($equipoId !== null) {
                    if ((int) ($detalle['cantidad'] ?? 1) !== 1) {
                        $validador->errors()->add("detalles.{$indice}.cantidad", 'Un equipo concreto se solicita con cantidad 1.');
                    }

                    if (in_array($equipoId, $equiposVistos, true)) {
                        $validador->errors()->add("detalles.{$indice}.equipo_id", 'El equipo está repetido en la solicitud.');
                    }

                    $equiposVistos[] = $equipoId;
                } else {
                    if (in_array($categoriaId, $categoriasVistas, true)) {
                        $validador->errors()->add("detalles.{$indice}.categoria_id", 'La categoría está repetida en la solicitud.');
                    }

                    $categoriasVistas[] = $categoriaId;
                }
            }
        });
    }
}
