<?php

use App\Http\Controllers\Api\SaludController;
use App\Http\Controllers\Api\V1\AlquilerController;
use App\Http\Controllers\Api\V1\ArchivoEquipoController;
use App\Http\Controllers\Api\V1\AsistenteController;
use App\Http\Controllers\Api\V1\AutenticacionController;
use App\Http\Controllers\Api\V1\CategoriaController;
use App\Http\Controllers\Api\V1\ClienteController;
use App\Http\Controllers\Api\V1\DisponibilidadController;
use App\Http\Controllers\Api\V1\EquipoController;
use App\Http\Controllers\Api\V1\IncidenciaController;
use App\Http\Controllers\Api\V1\MantenimientoController;
use App\Http\Controllers\Api\V1\PagoController;
use App\Http\Controllers\Api\V1\PanelController;
use App\Http\Controllers\Api\V1\RegistroAuditoriaController;
use App\Http\Controllers\Api\V1\ReservaController;
use App\Http\Controllers\Api\V1\SolicitudAlquilerController;
use App\Http\Controllers\Api\V1\UsuarioController;
use App\Http\Controllers\Api\V1\VincularClienteSolicitudController;
use Illuminate\Support\Facades\Route;

Route::get('/salud', SaludController::class)->name('salud');

Route::prefix('v1')->name('v1.')->group(function (): void {
    Route::post('autenticacion/iniciar-sesion', [AutenticacionController::class, 'login'])
        ->middleware('throttle:20,1')
        ->name('auth.login');

    // Asistente de Botpress: token con permisos limitados, límite de peticiones propio y solo estos endpoints.
    Route::prefix('asistente')->name('asistente.')->middleware(['auth:sanctum', 'activo', 'throttle:asistente'])->group(function (): void {
        Route::middleware('abilities:asistente:disponibilidad')->group(function (): void {
            Route::get('categorias', [AsistenteController::class, 'categorias'])->name('categorias');
            Route::get('disponibilidad', [AsistenteController::class, 'disponibilidad'])->name('disponibilidad');
        });

        Route::post('solicitudes-alquiler', [AsistenteController::class, 'store'])
            ->middleware('abilities:asistente:solicitudes')
            ->name('solicitudes-alquiler.store');
    });

    // Sistema interno: solo sesiones y tokens de acceso completo (un token limitado recibe 403).
    Route::middleware(['auth:sanctum', 'activo', 'completo'])->group(function (): void {
        Route::post('autenticacion/cerrar-sesion', [AutenticacionController::class, 'logout'])->name('auth.logout');
        Route::get('autenticacion/yo', [AutenticacionController::class, 'me'])->name('auth.me');

        Route::middleware('throttle:120,1')->group(function (): void {
            Route::get('panel', PanelController::class)->name('panel');

            Route::patch('usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar');
            Route::patch('usuarios/{usuario}/activar', [UsuarioController::class, 'activar'])->name('usuarios.activar');
            Route::apiResource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'usuario'])->except('destroy');

            Route::get('auditoria', [RegistroAuditoriaController::class, 'index'])->name('auditoria.index');

            Route::patch('clientes/{cliente}/desactivar', [ClienteController::class, 'desactivar'])->name('clientes.desactivar');
            Route::patch('clientes/{cliente}/activar', [ClienteController::class, 'activar'])->name('clientes.activar');
            Route::get('clientes/{cliente}/alquileres', [ClienteController::class, 'alquileres'])->name('clientes.alquileres');
            Route::apiResource('clientes', ClienteController::class)->parameters(['clientes' => 'cliente'])->except('destroy');

            Route::patch('categorias/{categoria}/estado', [CategoriaController::class, 'estado'])->name('categorias.estado');
            Route::apiResource('categorias', CategoriaController::class)->parameters(['categorias' => 'categoria']);

            Route::get('disponibilidad', [DisponibilidadController::class, 'index'])->name('disponibilidad.index');
            Route::get('equipos/{equipos}/disponibilidad', [DisponibilidadController::class, 'equipos'])->name('equipos.disponibilidad');
            Route::get('equipos/{equipos}/calendario', [DisponibilidadController::class, 'calendario'])->name('equipos.calendario');
            Route::get('equipos/{equipos}/historial', [EquipoController::class, 'historial'])->name('equipos.historial');
            Route::get('equipos/{equipos}/mantenimientos', [MantenimientoController::class, 'paraEquipo'])->name('equipos.mantenimientos');
            Route::patch('equipos/{equipos}/estado', [EquipoController::class, 'estado'])->name('equipos.estado');
            Route::get('equipos/{equipos}/archivos', [ArchivoEquipoController::class, 'index'])->name('equipos.archivos.index');
            Route::post('equipos/{equipos}/archivos', [ArchivoEquipoController::class, 'store'])->name('equipos.archivos.store');
            Route::get('equipos/{equipos}/archivos/{archivo}', [ArchivoEquipoController::class, 'download'])->name('equipos.archivos.download');
            Route::apiResource('equipos', EquipoController::class)->parameters(['equipos' => 'equipos'])->except('destroy');

            // Solicitudes de alquiler
            Route::post('solicitudes-alquiler/{solicitud_alquiler}/aprobar', [SolicitudAlquilerController::class, 'aprobar'])->name('solicitudes-alquiler.aprobar');
            Route::post('solicitudes-alquiler/{solicitud_alquiler}/rechazar', [SolicitudAlquilerController::class, 'rechazar'])->name('solicitudes-alquiler.rechazar');
            Route::post('solicitudes-alquiler/{solicitud_alquiler}/cancelar', [SolicitudAlquilerController::class, 'cancelar'])->name('solicitudes-alquiler.cancelar');
            Route::put('solicitudes-alquiler/{solicitud_alquiler}/cliente', VincularClienteSolicitudController::class)->name('solicitudes-alquiler.cliente');
            Route::get('solicitudes-alquiler/{solicitud_alquiler}/cotizacion', [SolicitudAlquilerController::class, 'cotizacion'])->name('solicitudes-alquiler.cotizacion');
            Route::get('solicitudes-alquiler/{solicitud_alquiler}/cotizacion/documento', [SolicitudAlquilerController::class, 'documentoCotizacion'])->name('solicitudes-alquiler.cotizacion.documento');
            Route::apiResource('solicitudes-alquiler', SolicitudAlquilerController::class)
                ->except('destroy')
                ->parameters(['solicitudes-alquiler' => 'solicitud_alquiler']);

            // Reservas (la ruta del historial va antes de {reserva})
            Route::get('reservas/cancelaciones', [ReservaController::class, 'cancelaciones'])->name('reservas.cancelaciones');
            Route::post('reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar'])->name('reservas.cancelar');
            Route::apiResource('reservas', ReservaController::class)->parameters(['reservas' => 'reserva'])->only(['index', 'show', 'store']);

            // Alquileres, entregas, devoluciones y pagos
            Route::post('alquileres/{alquiler}/cancelar', [AlquilerController::class, 'cancelar'])->name('alquileres.cancelar');
            Route::post('alquileres/{alquiler}/entregas', [AlquilerController::class, 'entregas'])->name('alquileres.entregas');
            Route::post('alquileres/{alquiler}/devoluciones', [AlquilerController::class, 'devoluciones'])->name('alquileres.devoluciones');
            Route::post('alquileres/{alquiler}/pagos', [PagoController::class, 'store'])->name('alquileres.pagos.store');
            Route::apiResource('alquileres', AlquilerController::class)->parameters(['alquileres' => 'alquiler'])->only(['index', 'show', 'store']);

            Route::get('pagos', [PagoController::class, 'index'])->name('pagos.index');
            Route::post('pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');

            // Incidencias
            Route::post('incidencias/{incidencia}/revisar', [IncidenciaController::class, 'revisar'])->name('incidencias.revisar');
            Route::post('incidencias/{incidencia}/resolver', [IncidenciaController::class, 'resolver'])->name('incidencias.resolver');
            Route::apiResource('incidencias', IncidenciaController::class)->parameters(['incidencias' => 'incidencia'])->only(['index', 'show', 'store']);

            // Mantenimientos
            Route::post('mantenimientos/{mantenimiento}/iniciar', [MantenimientoController::class, 'iniciar'])->name('mantenimientos.iniciar');
            Route::post('mantenimientos/{mantenimiento}/completar', [MantenimientoController::class, 'completar'])->name('mantenimientos.completar');
            Route::post('mantenimientos/{mantenimiento}/cancelar', [MantenimientoController::class, 'cancelar'])->name('mantenimientos.cancelar');
            Route::apiResource('mantenimientos', MantenimientoController::class)->parameters(['mantenimientos' => 'mantenimiento'])->only(['index', 'show', 'store']);
        });
    });
});
