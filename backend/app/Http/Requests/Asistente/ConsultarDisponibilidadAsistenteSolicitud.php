<?php

namespace App\Http\Requests\Asistente;

use App\Services\Availability\ServicioDisponibilidad;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;

class ConsultarDisponibilidadAsistenteSolicitud extends SolicitudAsistente
{
    public function rules(): array
    {
        return [
            'consulta' => ['required', 'string', 'min:2', 'max:100'],
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
        ];
    }

    public function messages(): array
    {
        return [
            'consulta.required' => 'Indique el equipo o la categoría que busca.',
            'inicio.required' => 'Indique la fecha de inicio.',
            'fin.required' => 'Indique la fecha de fin.',
            'fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ];
    }

    public function withValidator(Validator $validador): void
    {
        $validador->after(function (Validator $validador): void {
            if ($validador->errors()->isNotEmpty()) {
                return;
            }

            $inicio = (string) $this->input('inicio');
            $fin = (string) $this->input('fin');

            if ($inicio < app(ServicioDisponibilidad::class)->hoy()) {
                $validador->errors()->add('inicio', 'La fecha de inicio no puede ser anterior a hoy.');

                return;
            }

            $max = max(1, (int) config('asistente.maximo_dias'));

            if (Carbon::parse($inicio)->diffInDays(Carbon::parse($fin)) + 1 > $max) {
                $validador->errors()->add('fin', "El periodo no puede superar los {$max} días.");
            }
        });
    }
}
