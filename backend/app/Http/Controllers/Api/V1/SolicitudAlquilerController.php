<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentalRequests\CancelarSolicitudAlquilerSolicitud;
use App\Http\Requests\RentalRequests\GuardarSolicitudAlquilerSolicitud;
use App\Http\Requests\RentalRequests\ListarSolicitudesAlquilerSolicitud;
use App\Http\Requests\RentalRequests\RechazarSolicitudAlquilerSolicitud;
use App\Http\Resources\SolicitudAlquilerRecurso;
use App\Models\SolicitudAlquiler;
use App\Services\RentalRequests\ServicioCotizacion;
use App\Services\RentalRequests\ServicioSolicitudAlquiler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

// Atiende el registro y seguimiento de solicitudes y permite consultar su cotización.
class SolicitudAlquilerController extends Controller
{
    private const RELACIONES_LISTADO = [
        'cliente:id,nombre,tipo_documento,numero_documento',
        'detalles.equipos:id,codigo,nombre',
        'detalles.categoria:id,nombre',
        'reservas:id,solicitud_alquiler_id,codigo,estado',
    ];

    private const RELACIONES_DETALLE = [
        'cliente:id,nombre,tipo_documento,numero_documento',
        'detalles.equipos:id,codigo,nombre',
        'detalles.categoria:id,nombre',
        'reservas:id,solicitud_alquiler_id,codigo,estado',
        'creador:id,nombre',
        'responsableDecision:id,nombre',
    ];

    public function __construct(
        private readonly ServicioSolicitudAlquiler $solicitudes,
        private readonly ServicioCotizacion $cotizaciones,
    ) {}

    public function index(ListarSolicitudesAlquilerSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $paginador = SolicitudAlquiler::query()
            ->with(self::RELACIONES_LISTADO)
            ->when($busqueda !== null, fn ($consulta) => $consulta->where(fn ($interna) => $interna
                ->where('codigo', 'ilike', $busqueda)
                ->orWhere('prospecto_nombre', 'ilike', $busqueda)
                ->orWhereHas('cliente', fn ($cliente) => $cliente
                    ->where('nombre', 'ilike', $busqueda)
                    ->orWhere('numero_documento', 'ilike', $busqueda))))
            ->when($solicitud->filled('estado'), fn ($consulta) => $consulta->where('estado', $solicitud->input('estado')))
            ->when($solicitud->filled('origen'), fn ($consulta) => $consulta->where('origen', $solicitud->input('origen')))
            ->when($solicitud->filled('cliente_id'), fn ($consulta) => $consulta->where('cliente_id', $solicitud->integer('cliente_id')))
            ->when($solicitud->filled('desde'), fn ($consulta) => $consulta->where('fin_solicitado', '>=', $solicitud->input('desde')))
            ->when($solicitud->filled('hasta'), fn ($consulta) => $consulta->where('inicio_solicitado', '<=', $solicitud->input('hasta')))
            ->orderByDesc('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return SolicitudAlquilerRecurso::collection($paginador);
    }

    public function show(SolicitudAlquiler $solicitudAlquiler): SolicitudAlquilerRecurso
    {
        Gate::authorize('view', $solicitudAlquiler);

        return $this->recurso($solicitudAlquiler);
    }

    public function store(GuardarSolicitudAlquilerSolicitud $solicitud): JsonResponse
    {
        $creado = $this->solicitudes->crear($solicitud->validated(), $solicitud->user());

        return $this->recurso($creado)->response()->setStatusCode(201);
    }

    public function update(GuardarSolicitudAlquilerSolicitud $solicitud, SolicitudAlquiler $solicitudAlquiler): SolicitudAlquilerRecurso
    {
        return $this->recurso($this->solicitudes->actualizar($solicitudAlquiler, $solicitud->validated(), $solicitud->user()));
    }

    public function aprobar(Request $solicitud, SolicitudAlquiler $solicitudAlquiler): SolicitudAlquilerRecurso
    {
        Gate::authorize('aprobar', $solicitudAlquiler);

        return $this->recurso($this->solicitudes->aprobar($solicitudAlquiler, $solicitud->user()));
    }

    public function rechazar(RechazarSolicitudAlquilerSolicitud $solicitud, SolicitudAlquiler $solicitudAlquiler): SolicitudAlquilerRecurso
    {
        return $this->recurso($this->solicitudes->rechazar($solicitudAlquiler, $solicitud->string('motivo')->toString(), $solicitud->user()));
    }

    public function cancelar(CancelarSolicitudAlquilerSolicitud $solicitud, SolicitudAlquiler $solicitudAlquiler): SolicitudAlquilerRecurso
    {
        return $this->recurso($this->solicitudes->cancelar($solicitudAlquiler, $solicitud->input('motivo'), $solicitud->user()));
    }

    public function cotizacion(SolicitudAlquiler $solicitudAlquiler): JsonResponse
    {
        Gate::authorize('cotizar', $solicitudAlquiler);

        return response()->json(['data' => $this->cotizaciones->paraSolicitud($solicitudAlquiler)]);
    }

    public function documentoCotizacion(SolicitudAlquiler $solicitudAlquiler): Response
    {
        Gate::authorize('cotizar', $solicitudAlquiler);

        return response($this->cotizaciones->documento($solicitudAlquiler), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="cotizacion-'.$solicitudAlquiler->codigo.'.html"',
        ]);
    }

    private function recurso(SolicitudAlquiler $solicitud): SolicitudAlquilerRecurso
    {
        return new SolicitudAlquilerRecurso($solicitud->load(self::RELACIONES_DETALLE));
    }
}
