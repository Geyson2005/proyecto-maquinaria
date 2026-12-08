<?php

use App\Http\Middleware\AsegurarUsuarioEsActivo;
use App\Http\Middleware\ExigirTokenAccesoCompleto;
use App\Providers\ProveedorAsistente;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        ProveedorAsistente::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn (Request $solicitud) => $solicitud->is('api/*') ? null : route('login'));

        $middleware->alias([
            'activo' => AsegurarUsuarioEsActivo::class,
            'completo' => ExigirTokenAccesoCompleto::class,
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        // La barrera de tokens limitados se evalúa antes de resolver los parámetros de la ruta,
        // para que un token del asistente reciba 403 y no 404 en rutas con identificadores.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ExigirTokenAccesoCompleto::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $solicitud) => $solicitud->is('api/*') || $solicitud->expectsJson(),
        );

        // Respuestas de error uniformes para la API: { message, codigo }.
        $exceptions->render(function (AuthenticationException $e, Request $solicitud) {
            if ($solicitud->is('api/*')) {
                return response()->json([
                    'message' => 'No autenticado.',
                    'codigo' => 'UNAUTHENTICATED',
                ], 401);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $solicitud) {
            if ($solicitud->is('api/*')) {
                return response()->json([
                    'message' => 'No tiene permisos para realizar esta acción.',
                    'codigo' => 'FORBIDDEN',
                ], 403);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $solicitud) {
            if ($solicitud->is('api/*')) {
                return response()->json([
                    'message' => 'Recurso no encontrado.',
                    'codigo' => 'NOT_FOUND',
                ], 404);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $solicitud) {
            if ($solicitud->is('api/*')) {
                return response()->json([
                    'message' => 'Demasiadas peticiones. Intente nuevamente en unos instantes.',
                    'codigo' => 'TOO_MANY_REQUESTS',
                ], 429, $e->getHeaders());
            }
        });
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Vence las reservas activas cuya fecha de vencimiento ya pasó.
        $schedule->command('reservas:vencer')->everyFiveMinutes()->withoutOverlapping();

        // Registra una sola vez los alquileres que ya vencieron (el estado se calcula al consultar).
        $schedule->command('alquileres:marcar-atrasados')->hourly()->withoutOverlapping();
    })
    ->create();
