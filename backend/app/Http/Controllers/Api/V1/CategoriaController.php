<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\EstablecerCategoriaEstadoSolicitud;
use App\Http\Requests\Categories\GuardarCategoriaSolicitud;
use App\Http\Requests\Categories\ListaCategoriasSolicitud;
use App\Http\Resources\CategoriaRecurso;
use App\Models\CategoriaEquipo;
use App\Services\Categories\ServicioCategoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

// Atiende las operaciones del catálogo de categorías de equipos.
class CategoriaController extends Controller
{
    public function __construct(private readonly ServicioCategoria $categorias) {}

    public function index(ListaCategoriasSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $categorias = CategoriaEquipo::query()
            ->withCount('equipos')
            ->when($busqueda !== null, fn ($consulta) => $consulta->where('nombre', 'ilike', $busqueda))
            ->when($solicitud->filled('esta_activo'), fn ($consulta) => $consulta->where('esta_activo', $solicitud->boolean('esta_activo')))
            ->orderByRaw('lower(nombre) asc')
            ->orderBy('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return CategoriaRecurso::collection($categorias);
    }

    public function show(CategoriaEquipo $categoria): CategoriaRecurso
    {
        Gate::authorize('view', $categoria);

        return new CategoriaRecurso($categoria);
    }

    public function store(GuardarCategoriaSolicitud $solicitud): JsonResponse
    {
        $categoria = $this->categorias->crear($solicitud->validated(), $solicitud->user());

        return (new CategoriaRecurso($categoria))->response()->setStatusCode(201);
    }

    public function update(GuardarCategoriaSolicitud $solicitud, CategoriaEquipo $categoria): CategoriaRecurso
    {
        return new CategoriaRecurso($this->categorias->actualizar($categoria, $solicitud->validated(), $solicitud->user()));
    }

    public function estado(EstablecerCategoriaEstadoSolicitud $solicitud, CategoriaEquipo $categoria): CategoriaRecurso
    {
        $activo = $solicitud->boolean('esta_activo');

        return new CategoriaRecurso($this->categorias->establecerActivo($categoria, $activo, $solicitud->user()));
    }

    public function destroy(Request $solicitud, CategoriaEquipo $categoria): Response
    {
        Gate::authorize('delete', $categoria);

        $this->categorias->eliminar($categoria, $solicitud->user());

        return response()->noContent();
    }
}
