<?php

namespace App\Http\Requests\Availability;

use App\Http\Requests\ListaSolicitud;
use App\Models\Equipo;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Throwable;

// Consulta de disponibilidad de todos los equipos que cumplan los filtros.

// Valida el periodo y los filtros antes de consultar equipos disponibles.
class ConsultaDisponibilidadSolicitud extends ListaSolicitud
{
    // se verifica que el usuario puede ver cualquier equipo
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Equipo::class) ?? false;
    }

    // se verifica que el filtro de disponibilidad es válido
    public function rules(): array
    {
        return array_merge(parent::rules(), $this->reglasRango(), [
            'categoria_id' => ['nullable', 'integer', 'exists:categorias_equipos,id'],
            'equipo_id' => ['nullable', 'integer', 'exists:equipos,id'],
            'disponibilidad' => ['nullable', Rule::in(['all', 'disponible', 'indisponible'])],
        ]);
    }

    // se comprueban las fechas de inicio y fin
    protected function reglasRango(): array
    {
        return [
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fin' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:inicio',
                function (string $atributo, mixed $valor, Closure $rechazarValidacion): void {
                    $inicio = $this->input('inicio');

                    if (! is_string($inicio) || ! is_string($valor)) {
                        return;
                    }

                    try {
                        $dias = (int) Carbon::createFromFormat('!Y-m-d', $inicio)
                            ->diffInDays(Carbon::createFromFormat('!Y-m-d', $valor), true) + 1;
                    } catch (Throwable) {
                        return;
                    }

                    $maximo = max(1, (int) config('maquinaria.maximo_dias_rango_disponibilidad'));

                    if ($dias > $maximo) {
                        $rechazarValidacion("El rango de fechas no puede superar los {$maximo} días.");
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'inicio.required' => 'Indique la fecha inicial.',
            'inicio.date_format' => 'La fecha inicial debe tener el formato AAAA-MM-DD.',
            'fin.required' => 'Indique la fecha final.',
            'fin.date_format' => 'La fecha final debe tener el formato AAAA-MM-DD.',
            'fin.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
        ];
    }
}
