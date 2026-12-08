<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\GuardarUsuarioSolicitud;
use App\Http\Requests\Users\ListaUsuariosSolicitud;
use App\Http\Resources\UsuarioRecurso;
use App\Models\Usuario;
use App\Services\Users\ServicioUsuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

// Atiende la administración de usuarios y sus permisos de acceso.
class UsuarioController extends Controller
{
    public function __construct(private readonly ServicioUsuario $usuarios) {}

    public function index(ListaUsuariosSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $usuarios = Usuario::query()
            ->when($busqueda !== null, fn ($consulta) => $consulta->where(
                fn ($interna) => $interna->where('nombre', 'ilike', $busqueda)->orWhere('email', 'ilike', $busqueda)
            ))
            ->when($solicitud->filled('rol'), fn ($consulta) => $consulta->where('rol', $solicitud->input('rol')))
            ->when($solicitud->filled('esta_activo'), fn ($consulta) => $consulta->where('esta_activo', $solicitud->boolean('esta_activo')))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return UsuarioRecurso::collection($usuarios);
    }

    public function show(Usuario $usuario): UsuarioRecurso
    {
        Gate::authorize('view', $usuario);

        return new UsuarioRecurso($usuario);
    }

    public function store(GuardarUsuarioSolicitud $solicitud): JsonResponse
    {
        $usuario = $this->usuarios->crear($solicitud->validated(), $solicitud->user());

        return (new UsuarioRecurso($usuario))->response()->setStatusCode(201);
    }

    public function update(GuardarUsuarioSolicitud $solicitud, Usuario $usuario): UsuarioRecurso
    {
        return new UsuarioRecurso($this->usuarios->actualizar($usuario, $solicitud->validated(), $solicitud->user()));
    }

    public function desactivar(Request $solicitud, Usuario $usuario): UsuarioRecurso
    {
        Gate::authorize('cambiarEstado', $usuario);

        return new UsuarioRecurso($this->usuarios->desactivar($usuario, $solicitud->user()));
    }

    public function activar(Request $solicitud, Usuario $usuario): UsuarioRecurso
    {
        Gate::authorize('cambiarEstado', $usuario);

        return new UsuarioRecurso($this->usuarios->activar($usuario, $solicitud->user()));
    }
}
