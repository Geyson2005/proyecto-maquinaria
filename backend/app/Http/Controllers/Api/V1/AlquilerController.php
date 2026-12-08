<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rentals\CancelarSolicitudAlquiler;
use App\Http\Requests\Rentals\CrearSolicitudAlquiler;
use App\Http\Requests\Rentals\ListarAlquileresSolicitud;
use App\Http\Requests\Rentals\RegistrarEntregaSolicitud;
use App\Http\Requests\Rentals\RegistrarDevolucionSolicitud;
use App\Http\Resources\AlquilerRecurso;
use App\Models\Alquiler;
use App\Models\Reserva;
use App\Services\Rentals\ServicioEntrega;
use App\Services\Rentals\ServicioAlquiler;
use App\Services\Rentals\ServicioSeguimientoAlquiler;
use App\Services\Rentals\ServicioDevolucion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AlquilerController extends Controller
{
    private const RELACIONES_LISTA = [
        'cliente:id,nombre,tipo_documento,numero_documento',
        'detalles.equipos:id,codigo,nombre',
        'reserva:id,codigo',
    ];

    private const RELACIONES_DETALLE = [
        'cliente:id,nombre,tipo_documento,numero_documento',
        'reserva:id,codigo',
        'solicitudAlquiler:id,codigo',
        'detalles.equipos:id,codigo,nombre',
        'entregas.responsableEntrega:id,nombre',
        'entregas.detalles.detalleAlquiler.equipos:id,codigo,nombre',
        'devoluciones.responsableRegistro:id,nombre',
        'devoluciones.detalles.detalleAlquiler.equipos:id,codigo,nombre',
        'incidencias:id,codigo,alquiler_id,equipo_id,estado',
        'pagos.creador:id,nombre',
    ];

    public function __construct(
        private readonly ServicioAlquiler $alquileres,
        private readonly ServicioEntrega $entregas,
        private readonly ServicioDevolucion $devoluciones,
        private readonly ServicioSeguimientoAlquiler $seguimiento,
    ) {}

    public function index(ListarAlquileresSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $consulta = Alquiler::query()
            ->with(self::RELACIONES_LISTA)
            ->withSum(['pagos as monto_pagado' => fn ($pagos) => $pagos->where('estado', 'vigente')], 'monto')
            ->when($busqueda !== null, fn ($consultaFiltro) => $consultaFiltro->where(fn ($subconsulta) => $subconsulta
                ->where('codigo', 'ilike', $busqueda)
                ->orWhereHas('cliente', fn ($cliente) => $cliente
                    ->where('nombre', 'ilike', $busqueda)
                    ->orWhere('numero_documento', 'ilike', $busqueda))))
            ->when($solicitud->filled('cliente_id'), fn ($consultaFiltro) => $consultaFiltro->where('cliente_id', $solicitud->integer('cliente_id')))
            ->when($solicitud->filled('desde'), fn ($consultaFiltro) => $consultaFiltro->where('fecha_devolucion_prevista', '>=', $solicitud->input('desde')))
            ->when($solicitud->filled('hasta'), fn ($consultaFiltro) => $consultaFiltro->where('fecha_inicio', '<=', $solicitud->input('hasta')));

        if ($solicitud->filled('estado_seguimiento')) {
            $this->seguimiento->aplicarFiltro($consulta, $solicitud->string('estado_seguimiento')->toString());
        }

        $paginador = $consulta->orderByDesc('id')->paginate($solicitud->porPagina())->withQueryString();

        return AlquilerRecurso::collection($paginador);
    }

    public function show(Alquiler $alquiler): AlquilerRecurso
    {
        Gate::authorize('view', $alquiler);

        return $this->recurso($alquiler);
    }

    public function store(CrearSolicitudAlquiler $solicitud): JsonResponse
    {
        $usuario = $solicitud->user();

        if ($solicitud->filled('reserva_id')) {
            $monto = $solicitud->input('monto_total');

            $alquiler = $this->alquileres->crearDesdeReserva(
                Reserva::query()->findOrFail($solicitud->integer('reserva_id')),
                $monto === null || $monto === '' ? null : (string) $monto,
                $usuario,
            );
        } else {
            $alquiler = $this->alquileres->crearDirecto($solicitud->validated(), $usuario);
        }

        return $this->recurso($alquiler)->response()->setStatusCode(201);
    }

    public function cancelar(CancelarSolicitudAlquiler $solicitud, Alquiler $alquiler): AlquilerRecurso
    {
        return $this->recurso($this->alquileres->cancelar($alquiler, $solicitud->string('motivo')->toString(), $solicitud->user()));
    }

    public function entregas(RegistrarEntregaSolicitud $solicitud, Alquiler $alquiler): JsonResponse
    {
        $this->entregas->registrar($alquiler, $solicitud->validated(), $solicitud->user());

        return $this->recurso($alquiler)->response()->setStatusCode(201);
    }

    public function devoluciones(RegistrarDevolucionSolicitud $solicitud, Alquiler $alquiler): JsonResponse
    {
        $this->devoluciones->registrar($alquiler, $solicitud->validated(), $solicitud->user());

        return $this->recurso($alquiler)->response()->setStatusCode(201);
    }

    private function recurso(Alquiler $alquiler): AlquilerRecurso
    {
        $alquiler->refresh()
            ->load(self::RELACIONES_DETALLE)
            ->loadSum(['pagos as monto_pagado' => fn ($pagos) => $pagos->where('estado', 'vigente')], 'monto');

        return new AlquilerRecurso($alquiler);
    }
}