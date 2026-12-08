<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ExigirTokenAccesoCompleto
{
    public function handle(Request $solicitud, Closure $siguiente): Response
    {
        $token = $solicitud->user()?->currentAccessToken();

        if ($token !== null && ! $token->can('*')) {
            throw new AccessDeniedHttpException;
        }

        return $siguiente($solicitud);
    }
}
