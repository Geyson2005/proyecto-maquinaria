<?php

return [
    /*
    | Cuenta técnica del asistente (rol Asistente). No inicia sesión: solo funciona con su token.
    | El token se emite con «php artisan asistente:emitir-token» y se guarda únicamente en Botpress.
    */
    'correo_usuario' => env('ASISTENTE_CORREO', env('ASSISTANT_USER_EMAIL', 'asistente@maquinaria.test')),
    'nombre_usuario' => 'Asistente virtual',
    'nombre_token' => 'asistente',
    'dias_token' => (int) env('ASISTENTE_DIAS_TOKEN', env('ASSISTANT_TOKEN_DAYS', 90)),

    // Peticiones por minuto y por token.
    'limite_peticiones' => (int) env('ASISTENTE_LIMITE_PETICIONES', env('ASSISTANT_RATE_LIMIT', 30)),

    // Periodo máximo (en días) de una consulta o de una solicitud del asistente.
    'maximo_dias' => (int) env('ASISTENTE_MAXIMO_DIAS', env('ASSISTANT_MAX_RANGE_DAYS', 90)),

    // Ventana en la que la misma solicitud reenviada se considera un duplicado.
    'horas_duplicados' => 24,

    // Opciones que se devuelven cuando la búsqueda es ambigua.
    'maximo_opciones' => 5,

    // Equipos o categorías por solicitud.
    'maximo_detalles' => 5,
];
