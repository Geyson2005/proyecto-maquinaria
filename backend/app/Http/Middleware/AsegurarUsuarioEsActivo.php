<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Impide que una cuenta desactivada siga usando las rutas protegidas.
class AsegurarUsuarioEsActivo
{
    public function handle(Request $solicitud, Closure $siguiente): Response
    {
        $usuario = $solicitud->user();

        if ($usuario !== null && ! $usuario->esta_activo) {
            Auth::guard('web')->logout();

            if ($solicitud->hasSession()) {
                $solicitud->session()->invalidate();
                $solicitud->session()->regenerateToken();
            }

            return response()->json([
                'message' => 'Su cuenta ha sido desactivada. Contacte al administrador.',
                'codigo' => 'CUENTA_DESACTIVADA',
            ], 401);
        }

        return $siguiente($solicitud);
    }
}
