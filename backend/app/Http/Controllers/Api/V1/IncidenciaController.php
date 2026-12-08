<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Incidents\ListaIncidenciasSolicitud;
use App\Http\Requests\Incidents\ReportarIncidenciaSolicitud;
use App\Http\Requests\Incidents\ResolverIncidenciaSolicitud;
use App\Http\Resources\IncidenciaRecurso;
use App\Models\Incidencia;
use App\Services\Incidents\ServicioIncidencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

// Expone el reporte y seguimiento de las incidencias de los equipos.
class IncidenciaController extends Controller
{
    private const RELATIONS = [
        'equipos:id,codigo,nombre',
        'alquiler:id,codigo',
        'reportador:id,nombre',
        'revisor:id,nombre',
        'responsableResolucion:id,nombre',
    ];

    public function __construct(private readonly ServicioIncidencia $incidencias) {}

    public function index(ListaIncidenciasSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $paginador = Incidencia::query()
            ->with(self::RELATIONS)
            ->when($busqueda !== null, fn ($q) => $q->where(fn ($interna) => $interna
                ->where('codigo', 'ilike', $busqueda)
                ->orWhere('descripcion', 'ilike', $busqueda)
                ->orWhereHas('equipos', fn ($equipos) => $equipos
                    ->where('codigo', 'ilike', $busqueda)
                    ->orWhere('nombre', 'ilike', $busqueda))))
            ->when($solicitud->filled('estado'), fn ($q) => $q->where('estado', $solicitud->input('estado')))
            ->when($solicitud->filled('tipo'), fn ($q) => $q->where('tipo', $solicitud->input('tipo')))
            ->when($solicitud->filled('gravedad'), fn ($q) => $q->where('gravedad', $solicitud->input('gravedad')))
            ->when($solicitud->filled('equipo_id'), fn ($q) => $q->where('equipo_id', $solicitud->integer('equipo_id')))
            ->when($solicitud->filled('alquiler_id'), fn ($q) => $q->where('alquiler_id', $solicitud->integer('alquiler_id')))
            ->orderByDesc('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return IncidenciaRecurso::collection($paginador);
    }

    public function show(Incidencia $incidencia): IncidenciaRecurso
    {
        Gate::authorize('view', $incidencia);

        return $this->recurso($incidencia);
    }

    public function store(ReportarIncidenciaSolicitud $solicitud): JsonResponse
    {
        $incidencia = $this->incidencias->reportar($solicitud->validated(), $solicitud->user());

        return $this->recurso($incidencia)->response()->setStatusCode(201);
    }

    public function revisar(Request $solicitud, Incidencia $incidencia): IncidenciaRecurso
    {
        Gate::authorize('revisar', $incidencia);

        return $this->recurso($this->incidencias->revisar($incidencia, $solicitud->user()));
    }

    public function resolver(ResolverIncidenciaSolicitud $solicitud, Incidencia $incidencia): IncidenciaRecurso
    {
        return $this->recurso(
            $this->incidencias->resolver($incidencia, $solicitud->string('notas_resolucion')->toString(), $solicitud->user())
        );
    }

    private function recurso(Incidencia $incidencia): IncidenciaRecurso
    {
        return new IncidenciaRecurso($incidencia->load(self::RELATIONS));
    }
}
