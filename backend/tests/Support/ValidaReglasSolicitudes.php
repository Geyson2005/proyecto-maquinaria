<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Validator;

// Permite probar las reglas de validación de un Form Request sin hacer una petición HTTP.

trait ValidaReglasSolicitudes
{
    protected function erroresDe(string $solicitudClass, array $datos): array
    {
        $solicitud = $solicitudClass::create('/prueba', 'POST', $datos);
        $validador = Validator::make($datos, $solicitud->rules(), $solicitud->messages());
        $validador->fails();

        return $validador->errors()->toArray();
    }

    protected function camposInvalidos(string $solicitudClass, array $datos): array
    {
        $campos = array_keys($this->erroresDe($solicitudClass, $datos));
        sort($campos);

        return $campos;
    }
}
