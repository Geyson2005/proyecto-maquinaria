<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\GuardarClienteSolicitud;
use App\Http\Requests\Customers\ListaClientesSolicitud;
use App\Http\Resources\AlquilerRecurso;
use App\Http\Resources\ClienteRecurso;
use App\Models\Alquiler;
use App\Models\Cliente;
use App\Services\Customers\ServicioCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

// Expone la ficha del cliente y permite consultar sus alquileres.
class ClienteController extends Controller
{
    public function __construct(private readonly ServicioCliente $clientes) {}

    public function index(ListaClientesSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $clientes = Cliente::query()
            ->when($busqueda !== null, fn ($consulta) => $consulta->where(
                fn ($interna) => $interna->where('nombre', 'ilike', $busqueda)->orWhere('numero_documento', 'ilike', $busqueda)
            ))
            ->when($solicitud->filled('esta_activo'), fn ($consulta) => $consulta->where('esta_activo', $solicitud->boolean('esta_activo')))
            ->when($solicitud->filled('tipo_documento'), fn ($consulta) => $consulta->where('tipo_documento', $solicitud->input('tipo_documento')))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return ClienteRecurso::collection($clientes);
    }

    public function show(Cliente $cliente): ClienteRecurso
    {
        Gate::authorize('view', $cliente);

        return new ClienteRecurso($cliente);
    }

    public function store(GuardarClienteSolicitud $solicitud): JsonResponse
    {
        $cliente = $this->clientes->crear($solicitud->validated(), $solicitud->user());

        return (new ClienteRecurso($cliente))->response()->setStatusCode(201);
    }

    public function update(GuardarClienteSolicitud $solicitud, Cliente $cliente): ClienteRecurso
    {
        return new ClienteRecurso($this->clientes->actualizar($cliente, $solicitud->validated(), $solicitud->user()));
    }

    public function desactivar(Request $solicitud, Cliente $cliente): ClienteRecurso
    {
        Gate::authorize('cambiarEstado', $cliente);

        return new ClienteRecurso($this->clientes->establecerActivo($cliente, false, $solicitud->user()));
    }

    public function activar(Request $solicitud, Cliente $cliente): ClienteRecurso
    {
        Gate::authorize('cambiarEstado', $cliente);

        return new ClienteRecurso($this->clientes->establecerActivo($cliente, true, $solicitud->user()));
    }

    public function alquileres(ListaClientesSolicitud $solicitud, Cliente $cliente): AnonymousResourceCollection
    {
        Gate::authorize('view', $cliente);

        $alquileres = Alquiler::query()
            ->with('detalles.equipos:id,codigo,nombre')
            ->where('cliente_id', $cliente->id)
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return AlquilerRecurso::collection($alquileres);
    }
}
