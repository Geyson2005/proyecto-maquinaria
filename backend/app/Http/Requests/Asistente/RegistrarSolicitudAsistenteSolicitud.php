<?php

namespace App\Http\Requests\Asistente;

use App\Services\Availability\ServicioDisponibilidad;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;

class RegistrarSolicitudAsistenteSolicitud extends SolicitudAsistente
{
    protected function prepareForValidation(): void
    {
        // La clave de idempotencia llega en el encabezado Idempotency-Key.
        $this->merge(['clave_idempotencia' => $this->header('Idempotency-Key')]);
    }

    public function rules(): array
    {
        return [
            'clave_idempotencia' => ['required', 'string', 'min:8', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'prospecto' => ['required', 'array'],
            'prospecto.nombre' => ['required', 'string', 'min:3', 'max:150'],
            'prospecto.documento' => ['required', 'string', 'regex:/^[A-Za-z0-9]{6,20}$/'],
            'prospecto.telefono' => ['required', 'string', 'regex:/^[0-9+()\-\s]{6,20}$/'],
            'prospecto.email' => ['nullable', 'email', 'max:150'],
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'notas' => ['nullable', 'string', 'max:500'],
            'detalles' => ['required', 'array', 'min:1', 'max:'.max(1, (int) config('asistente.maximo_detalles'))],
            'detalles.*.equipo_id' => ['nullable', 'integer', 'exists:equipos,id'],
            'detalles.*.categoria_id' => ['nullable', 'integer', 'exists:categorias_equipos,id'],
            'detalles.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'clave_idempotencia.required' => 'Falta el encabezado Idempotency-Key.',
            'clave_idempotencia.min' => 'El encabezado Idempotency-Key debe tener al menos 8 caracteres.',
            'clave_idempotencia.regex' => 'El encabezado Idempotency-Key solo admite letras, números y . _ : -',
            'prospecto.required' => 'Indique los datos del solicitante.',
            'prospecto.nombre.required' => 'Indique el nombre del solicitante.',
            'prospecto.nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
            'prospecto.documento.required' => 'Indique el documento del solicitante.',
            'prospecto.documento.regex' => 'El documento debe tener entre 6 y 20 letras o números.',
            'prospecto.telefono.required' => 'Indique el teléfono del solicitante.',
            'prospecto.telefono.regex' => 'El teléfono debe tener entre 6 y 20 caracteres (números, +, espacios o guiones).',
            'prospecto.email.email' => 'El correo no es válido.',
            'inicio.required' => 'Indique la fecha de inicio.',
            'fin.required' => 'Indique la fecha de fin.',
            'fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
            'detalles.required' => 'Indique al menos un equipo o una categoría.',
            'detalles.min' => 'Indique al menos un equipo o una categoría.',
        ];
    }

    public function withValidator(Validator $validador): void
    {
        $validador->after(function (Validator $validador): void {
            if ($validador->errors()->isNotEmpty()) {
                $this->validarDetalles($validador);

                return;
            }

            $inicio = (string) $this->input('inicio');
            $fin = (string) $this->input('fin');

            if ($inicio < app(ServicioDisponibilidad::class)->hoy()) {
                $validador->errors()->add('inicio', 'La fecha de inicio no puede ser anterior a hoy.');
            } elseif (Carbon::parse($inicio)->diffInDays(Carbon::parse($fin)) + 1 > max(1, (int) config('asistente.maximo_dias'))) {
                $validador->errors()->add('fin', 'El periodo no puede superar los '.config('asistente.maximo_dias').' días.');
            }

            $this->validarDetalles($validador);
        });
    }

    private function validarDetalles(Validator $validador): void
    {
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
    }
}
