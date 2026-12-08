<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reservations\CancelarReservaSolicitud;
use App\Http\Requests\Reservations\CrearReservaSolicitud;
use App\Http\Requests\Reservations\ListaCancelacionesSolicitud;
use App\Http\Requests\Reservations\ListaReservasSolicitud;
use App\Http\Resources\ReservaRecurso;
use App\Models\Reserva;
use App\Models\SolicitudAlquiler;
use App\Services\Reservations\ServicioReserva;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

// Atiende la creación, consulta y cancelación de reservas.
class ReservaController extends Controller
{
    private const RELATIONS = [
        'cliente:id,nombre,tipo_documento,numero_documento',
        'solicitudAlquiler:id,codigo',
        'detalles.equipos:id,codigo,nombre',
        'cancelador:id,nombre',
    ];

    public function __construct(private readonly ServicioReserva $reservas) {}

    public function index(ListaReservasSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $paginador = Reserva::query()
            ->with(self::RELATIONS)
            ->when($busqueda !== null, fn ($consulta) => $consulta->where(fn ($interna) => $interna
                ->where('codigo', 'ilike', $busqueda)
                ->orWhereHas('cliente', fn ($cliente) => $cliente
                    ->where('nombre', 'ilike', $busqueda)
                    ->orWhere('numero_documento', 'ilike', $busqueda))))
            ->when($solicitud->filled('estado'), fn ($consulta) => $consulta->where('estado', $solicitud->input('estado')))
            ->when($solicitud->filled('cliente_id'), fn ($consulta) => $consulta->where('cliente_id', $solicitud->integer('cliente_id')))
            ->when($solicitud->filled('solicitud_alquiler_id'), fn ($consulta) => $consulta->where('solicitud_alquiler_id', $solicitud->integer('solicitud_alquiler_id')))
            ->when($solicitud->filled('desde'), fn ($consulta) => $consulta->where('fecha_fin', '>=', $solicitud->input('desde')))
            ->when($solicitud->filled('hasta'), fn ($consulta) => $consulta->where('fecha_inicio', '<=', $solicitud->input('hasta')))
            ->orderByDesc('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return ReservaRecurso::collection($paginador);
    }

    public function show(Reserva $reserva): ReservaRecurso
    {
        Gate::authorize('view', $reserva);

        return $this->recurso($reserva);
    }

    public function store(CrearReservaSolicitud $solicitud): JsonResponse
    {
        $usuario = $solicitud->user();

        if ($solicitud->filled('solicitud_alquiler_id')) {
            $reserva = $this->reservas->crearDesdeSolicitud(
                SolicitudAlquiler::query()->findOrFail($solicitud->integer('solicitud_alquiler_id')),
                (array) $solicitud->input('ids_equipos', []),
                $solicitud->input('vence_en'),
                $usuario,
            );
        } else {
            $reserva = $this->reservas->crearDirecto($solicitud->validated(), $usuario);
        }

        return $this->recurso($reserva)->response()->setStatusCode(201);
    }

    public function cancelar(CancelarReservaSolicitud $solicitud, Reserva $reserva): ReservaRecurso
    {
        return $this->recurso(
            $this->reservas->cancelar($reserva, $solicitud->string('motivo')->toString(), $solicitud->user())
        );
    }

    public function cancelaciones(ListaCancelacionesSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $paginador = Reserva::query()
            ->with(self::RELATIONS)
            ->where('estado', 'cancelado')
            ->when($busqueda !== null, fn ($consulta) => $consulta->where(fn ($interna) => $interna
                ->where('codigo', 'ilike', $busqueda)
                ->orWhere('motivo_cancelacion', 'ilike', $busqueda)
                ->orWhereHas('cliente', fn ($cliente) => $cliente->where('nombre', 'ilike', $busqueda))))
            ->when($solicitud->filled('cliente_id'), fn ($consulta) => $consulta->where('cliente_id', $solicitud->integer('cliente_id')))
            ->when($solicitud->filled('desde'), fn ($consulta) => $consulta->where('cancelado_en', '>=', $this->inicioDelDia($solicitud->input('desde'))))
            ->when($solicitud->filled('hasta'), fn ($consulta) => $consulta->where('cancelado_en', '<=', $this->finDelDia($solicitud->input('hasta'))))
            ->orderByDesc('cancelado_en')
            ->orderByDesc('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return ReservaRecurso::collection($paginador);
    }

    private function recurso(Reserva $reserva): ReservaRecurso
    {
        return new ReservaRecurso($reserva->load(self::RELATIONS));
    }

    private function inicioDelDia(string $fecha): Carbon
    {
        return Carbon::parse($fecha, config('maquinaria.zona_horaria'))->startOfDay()->setTimezone(config('app.timezone'));
    }

    private function finDelDia(string $fecha): Carbon
    {
        return Carbon::parse($fecha, config('maquinaria.zona_horaria'))->endOfDay()->setTimezone(config('app.timezone'));
    }
}
