<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Validator;

// Permite probar las reglas de validación de un Form Request sin hacer una petición HTTP.

trait ValidatesRequestRules
{
    
    protected function erroresDe(string $requestClass, array $datos): array
    {
        $request = $requestClass::create('/prueba', 'POST', $datos);
        $validator = Validator::make($datos, $request->rules(), $request->messages());
        $validator->fails();

        return $validator->errors()->toArray();
    }

    
    protected function camposInvalidos(string $requestClass, array $datos): array
    {
        $campos = array_keys($this->erroresDe($requestClass, $datos));
        sort($campos);

        return $campos;
    }
}