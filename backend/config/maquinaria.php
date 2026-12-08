<?php

return [

    /*

    |--------------------------------------------------------------------------

    | Zona horaria del negocio

    |--------------------------------------------------------------------------

    | Define qué día es «hoy» para la disponibilidad. Las fechas y horas se siguen

    | guardando en UTC; solo el cálculo de «hoy» usa esta zona.

    */

    'zona_horaria' => env('BUSINESS_TIMEZONE', 'America/Lima'),

    /*

    |--------------------------------------------------------------------------

    | Rango máximo de una consulta de disponibilidad (en días)

    |--------------------------------------------------------------------------

    */

    'maximo_dias_rango_disponibilidad' => (int) env('AVAILABILITY_MAX_RANGE_DAYS', 366),

    /*

    |--------------------------------------------------------------------------

    | Archivos adjuntos de los equipos

    |--------------------------------------------------------------------------

    | Se guardan en un disco privado: solo se descargan por la API autenticada.

    */

    'archivos' => [

        'disk' => env('EQUIPMENT_FILES_DISK', 'local'),

        'max_kb' => (int) env('EQUIPMENT_FILE_MAX_KB', 5120),

        'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],

    ],

    /*

    |--------------------------------------------------------------------------

    | Alquileres

    |--------------------------------------------------------------------------

    | Días de anticipación para marcar un alquiler como «Próximo a vencer».

    */

    'alquileres' => [

        'dias_proximo_vencimiento' => (int) env('RENTAL_DUE_SOON_DAYS', 2),

    ],

];
