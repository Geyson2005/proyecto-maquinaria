<?php

namespace App\Http\Requests\Availability;

use App\Http\Requests\ListRequest;
use App\Models\Equipment;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Throwable;

// Consulta de disponibilidad de todos los equipos que cumplan los filtros.

class AvailabilityQueryRequest extends ListRequest
{

    // se verifica que el usuario puede ver cualquier equipo
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Equipment::class) ?? false;
    }


    // se verifica que el filtro de disponibilidad es válido
    public function rules(): array
    {
        return array_merge(parent::rules(), $this->rangeRules(), [
            'category_id' => ['nullable', 'integer', 'exists:equipment_categories,id'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'availability' => ['nullable', Rule::in(['all', 'available', 'unavailable'])],
        ]);
    }

    // se comprueban las fechas de inicio y fin
    protected function rangeRules(): array
    {
        return [
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:start',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $start = $this->input('start');

                    if (! is_string($start) || ! is_string($value)) {
                        return;
                    }

                    try {
                        $days = (int) Carbon::createFromFormat('!Y-m-d', $start)
                            ->diffInDays(Carbon::createFromFormat('!Y-m-d', $value), true) + 1;
                    } catch (Throwable) {
                        return;
                    }

                    $max = max(1, (int) config('maquinaria.availability_max_range_days'));

                    if ($days > $max) {
                        $fail("El rango de fechas no puede superar los {$max} días.");
                    }
                },
            ],
        ];
    }

    
    public function messages(): array
    {
        return [
            'start.required' => 'Indique la fecha inicial.',
            'start.date_format' => 'La fecha inicial debe tener el formato AAAA-MM-DD.',
            'end.required' => 'Indique la fecha final.',
            'end.date_format' => 'La fecha final debe tener el formato AAAA-MM-DD.',
            'end.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
        ];
    }
}