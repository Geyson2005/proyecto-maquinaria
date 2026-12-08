<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

// Responde a la comprobación de salud que permite verificar si el backend está disponible.
class SaludController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'estado' => 'ok',
            'message' => 'API funcionando',
        ]);
    }
}
