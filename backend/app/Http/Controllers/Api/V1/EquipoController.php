<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoEquipo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Equipment\CambiarEstadoEquipoSolicitud;
use App\Http\Requests\Equipment\GuardarEquipoSolicitud;
use App\Http\Requests\Equipment\ListaEquipoHistorialSolicitud;
use App\Http\Requests\Equipment\ListaEquipoSolicitud;
use App\Http\Resources\EquipoRecurso;
use App\Http\Resources\HistorialEstadoEquipoRecurso;
use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Equipment\ServicioEquipo;
use App\Services\Equipment\ServicioEquipoEstado;
use App\Services\Equipment\ServicioEquipoHistorial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

// Atiende las consultas y cambios de equipos, incluyendo su historial y disponibilidad.
class EquipoController extends Controller
{
    public function __construct(
        private readonly ServicioEquipo $equipos,
        private readonly ServicioEquipoEstado $estados,
        private readonly ServicioEquipoHistorial $historial,
        private readonly ServicioDisponibilidad $disponibilidad,
    ) {}

    public function index(ListaEquipoSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $paginador = Equipo::query()
            ->with('categoria:id,nombre,esta_activo')
            ->when($busqueda !== null, fn ($consulta) => $consulta->where(fn ($interna) => $interna
                ->where('nombre', 'ilike', $busqueda)
                ->orWhere('codigo', 'ilike', $busqueda)
                ->orWhere('marca', 'ilike', $busqueda)
                ->orWhere('modelo', 'ilike', $busqueda)))
            ->when($solicitud->filled('categoria_id'), fn ($consulta) => $consulta->where('categoria_id', $solicitud->integer('categoria_id')))
            ->when($solicitud->filled('estado'), fn ($consulta) => $consulta->where('estado', $solicitud->input('estado')))
            ->orderByRaw('lower(codigo)')
            ->orderBy('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        $this->aplicarEstadoEfectivo($paginador->getCollection());

        return EquipoRecurso::collection($paginador);
    }

    public function show(Equipo $equipos): EquipoRecurso
    {
        Gate::authorize('view', $equipos);

        $equipos->load('categoria:id,nombre,esta_activo');
        $this->aplicarEstadoEfectivo(collect([$equipos]));

        return new EquipoRecurso($equipos);
    }

    public function store(GuardarEquipoSolicitud $solicitud): JsonResponse
    {
        $equipos = $this->equipos->crear($solicitud->validated(), $solicitud->user());
        $equipos->load('categoria:id,nombre,esta_activo');
        $this->aplicarEstadoEfectivo(collect([$equipos]));

        return (new EquipoRecurso($equipos))->response()->setStatusCode(201);
    }

    public function update(GuardarEquipoSolicitud $solicitud, Equipo $equipos): EquipoRecurso
    {
        $equipos = $this->equipos->actualizar($equipos, $solicitud->validated(), $solicitud->user());
        $equipos->load('categoria:id,nombre,esta_activo');
        $this->aplicarEstadoEfectivo(collect([$equipos]));

        return new EquipoRecurso($equipos);
    }

    public function estado(CambiarEstadoEquipoSolicitud $solicitud, Equipo $equipos): EquipoRecurso
    {
        $cambiosRealizados = $this->estados->cambiarEstado(
            $equipos,
            EstadoEquipo::from($solicitud->string('estado')->toString()),
            $solicitud->input('motivo'),
            $solicitud->user(),
            manual: true,
        );

        $cambiosRealizados->load('categoria:id,nombre,esta_activo');
        $this->aplicarEstadoEfectivo(collect([$cambiosRealizados]));

        return new EquipoRecurso($cambiosRealizados);
    }

    public function historial(ListaEquipoHistorialSolicitud $solicitud, Equipo $equipos): AnonymousResourceCollection
    {
        $eventos = $this->historial->paginar($equipos, [
            'tipo' => $solicitud->input('tipo'),
            'desde' => $solicitud->input('desde'),
            'hasta' => $solicitud->input('hasta'),
        ], $solicitud->porPagina());

        return HistorialEstadoEquipoRecurso::collection($eventos->withQueryString());
    }

    private function aplicarEstadoEfectivo(Collection $equipos): void
    {
        $mapear = $this->disponibilidad->estadosEfectivos($equipos);

        foreach ($equipos as $detalle) {
            $detalle->setAttribute('estado_efectivo', $mapear[$detalle->id] ?? $detalle->estado->value);
        }
    }
}
