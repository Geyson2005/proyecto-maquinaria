<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\CancelarMantenimientoSolicitud;
use App\Http\Requests\Maintenance\CompletarMantenimientoSolicitud;
use App\Http\Requests\Maintenance\ListarMantenimientosSolicitud;
use App\Http\Requests\Maintenance\GuardarMantenimientoSolicitud;
use App\Http\Resources\MantenimientoRecurso;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Services\Maintenance\ServicioMantenimiento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class MantenimientoController extends Controller
{
    private const RELACIONES = ['equipos:id,codigo,nombre', 'tecnico:id,nombre', 'incidencia:id,codigo'];

    public function __construct(private readonly ServicioMantenimiento $mantenimientos) {}

    public function index(ListarMantenimientosSolicitud $solicitud): AnonymousResourceCollection
    {
        $consulta = $this->filtrar($solicitud, Mantenimiento::query()->with(self::RELACIONES))
            ->when($solicitud->filled('equipo_id'), fn ($consultaFiltro) => $consultaFiltro->where('equipo_id', $solicitud->integer('equipo_id')));

        return MantenimientoRecurso::collection($consulta->paginate($solicitud->porPagina())->withQueryString());
    }

    public function show(Mantenimiento $mantenimiento): MantenimientoRecurso
    {
        Gate::authorize('view', $mantenimiento);

        return $this->recurso($mantenimiento);
    }

    public function store(GuardarMantenimientoSolicitud $solicitud): JsonResponse
    {
        $mantenimiento = $this->mantenimientos->crear($solicitud->validated(), $solicitud->user());

        return $this->recurso($mantenimiento)->response()->setStatusCode(201);
    }

    public function iniciar(Request $solicitud, Mantenimiento $mantenimiento): MantenimientoRecurso
    {
        Gate::authorize('iniciar', $mantenimiento);

        return $this->recurso($this->mantenimientos->iniciar($mantenimiento, $solicitud->user()));
    }

    public function completar(CompletarMantenimientoSolicitud $solicitud, Mantenimiento $mantenimiento): MantenimientoRecurso
    {
        return $this->recurso($this->mantenimientos->completar($mantenimiento, $solicitud->validated(), $solicitud->user()));
    }

    public function cancelar(CancelarMantenimientoSolicitud $solicitud, Mantenimiento $mantenimiento): MantenimientoRecurso
    {
        return $this->recurso($this->mantenimientos->cancelar($mantenimiento, $solicitud->string('motivo')->toString(), $solicitud->user()));
    }

    public function paraEquipo(ListarMantenimientosSolicitud $solicitud, Equipo $equipos): AnonymousResourceCollection
    {
        $consulta = $this->filtrar($solicitud, Mantenimiento::query()->with(self::RELACIONES))->where('equipo_id', $equipos->id);

        $siguiente = Mantenimiento::query()
            ->where('equipo_id', $equipos->id)
            ->where('estado', 'completado')
            ->where('tipo', 'preventivo')
            ->orderByDesc('completado_en')
            ->first();

        return MantenimientoRecurso::collection($consulta->paginate($solicitud->porPagina())->withQueryString())
            ->additional(['fecha_proximo_mantenimiento' => $siguiente?->fecha_proximo_mantenimiento?->toDateString()]);
    }

    private function filtrar(ListarMantenimientosSolicitud $solicitud, Builder $consulta): Builder
    {
        $busqueda = $solicitud->terminoBusqueda();

        return $consulta
            ->when($busqueda !== null, fn ($consultaFiltro) => $consultaFiltro->where(fn ($subconsulta) => $subconsulta
                ->where('codigo', 'ilike', $busqueda)
                ->orWhere('descripcion', 'ilike', $busqueda)
                ->orWhereHas('equipos', fn ($equipos) => $equipos
                    ->where('codigo', 'ilike', $busqueda)
                    ->orWhere('nombre', 'ilike', $busqueda))))
            ->when($solicitud->filled('tipo'), fn ($consultaFiltro) => $consultaFiltro->where('tipo', $solicitud->input('tipo')))
            ->when($solicitud->filled('estado'), fn ($consultaFiltro) => $consultaFiltro->where('estado', $solicitud->input('estado')))
            ->when($solicitud->filled('tecnico_id'), fn ($consultaFiltro) => $consultaFiltro->where('tecnico_id', $solicitud->integer('tecnico_id')))
            ->when($solicitud->filled('desde'), fn ($consultaFiltro) => $consultaFiltro->where(fn ($subconsulta) => $subconsulta
                ->whereNull('fecha_fin')
                ->orWhere('fecha_fin', '>=', $solicitud->input('desde'))))
            ->when($solicitud->filled('hasta'), fn ($consultaFiltro) => $consultaFiltro->where('fecha_inicio', '<=', $solicitud->input('hasta')))
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id');
    }

    private function recurso(Mantenimiento $mantenimiento): MantenimientoRecurso
    {
        return new MantenimientoRecurso($mantenimiento->load(self::RELACIONES));
    }
}