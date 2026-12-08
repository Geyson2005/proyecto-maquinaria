<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;

class ProveedorAsistente extends ServiceProvider
{
    public function boot(): void
    {
        // Cada token tiene su propio límite. Si falta el token, se utiliza la IP.
        RateLimiter::for('asistente', function (Request $solicitud): Limit {
            $token = $solicitud->user()?->currentAccessToken();
            $clave = $token instanceof PersonalAccessToken ? 'token:'.$token->getKey() : 'ip:'.$solicitud->ip();

            return Limit::perMinute(max(1, (int) config('asistente.limite_peticiones')))->by($clave);
        });
    }
}
