<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datos para los seeders
    |--------------------------------------------------------------------------
    | Se leen del .env. Nunca se escriben credenciales dentro del código.
    */

    'admin' => [
        'nombre' => env('SEED_ADMIN_NAME', 'Administrador'),
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],

    'demo_password' => env('SEED_DEMO_PASSWORD'),

];
