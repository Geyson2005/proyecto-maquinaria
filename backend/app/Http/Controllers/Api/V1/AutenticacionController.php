<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\InicioSesionSolicitud;
use App\Http\Resources\UsuarioRecurso;
use App\Services\Auth\ServicioAutenticacion;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Recibe las peticiones de acceso y devuelve los datos del usuario autenticado.
class AutenticacionController extends Controller
{
    public function __construct(private readonly ServicioAutenticacion $autenticacion) {}

    public function login(InicioSesionSolicitud $solicitud): UsuarioRecurso
    {
        abort_unless(
            $solicitud->hasSession(),
            400,
            'La sesión no está disponible. Acceda desde la aplicación web autorizada.',
        );

        $usuario = $this->autenticacion->iniciarSesion(
            (string) $solicitud->input('email'),
            (string) $solicitud->input('password'),
            $solicitud,
        );

        return new UsuarioRecurso($usuario);
    }

    public function logout(Request $solicitud): Response
    {
        $this->autenticacion->cerrarSesion($solicitud->user(), $solicitud);

        return response()->noContent();
    }

    public function me(Request $solicitud): UsuarioRecurso
    {
        return new UsuarioRecurso($solicitud->user());
    }
}
